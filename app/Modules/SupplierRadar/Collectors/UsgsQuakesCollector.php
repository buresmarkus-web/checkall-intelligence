<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * USGS-Erdbebenmeldungen (Magnitude 4,5 und mehr, letzte 7 Tage). Je Land das stärkste Beben; die Zuordnung erfolgt nach der Ortsangabe der Meldung
 * („… km S of Ort, Land“, config/supplier.php → quake_names). Beben auf See ohne Landbezug werden keinem Land zugeordnet (so steht es in der Lizenzangabe).
 * Länder ohne Meldung bekommen keine Zeile: „kein Beben“ ist ein gültiges Ergebnis, solange die Quelle zuletzt erfolgreich abgerufen wurde.
 */
class UsgsQuakesCollector implements Collector
{
    public function collect(): array
    {
        $r = Http::timeout(40)->retry(2, 2000, throw: false)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(config('freshradar.sources.usgs_quakes.url'));
        if (! $r->successful()) {
            throw new RuntimeException('USGS: HTTP '.$r->status());
        }
        $features = $r->json('features');
        if (! is_array($features)) {
            throw new RuntimeException('USGS: unerwartetes Format (Feld "features" fehlt)');
        }
        $names = config('supplier.quake_names');
        $best = [];
        foreach ($features as $f) {
            $p = $f['properties'] ?? [];
            if (($p['type'] ?? 'earthquake') !== 'earthquake' || ! is_numeric($p['mag'] ?? null) || empty($p['place'])) {
                continue;
            }
            $tail = trim((string) preg_replace('/^.*,\s*/', '', (string) $p['place']));
            $iso = $names[$tail] ?? null;
            if ($iso === null) {
                continue;
            }
            $best[$iso]['count'] = ($best[$iso]['count'] ?? 0) + 1;
            if (! isset($best[$iso]['mag']) || $p['mag'] > $best[$iso]['mag']) {
                $best[$iso] += ['mag' => 0, 'place' => ''];
                $best[$iso]['mag'] = (float) $p['mag'];
                $best[$iso]['place'] = (string) preg_replace('/^\d+\s*km\s+\S+\s+of\s+/', '', (string) $p['place']);
                $best[$iso]['time'] = isset($p['time']) ? date('c', (int) ($p['time'] / 1000)) : null;
            }
        }
        $rows = [];
        foreach ($best as $iso => $b) {
            $rows[] = ['subject_type' => 'country', 'subject_key' => $iso, 'metric' => 'quake_max_mag', 'period' => 'week', 'value' => $b['mag'], 'valid_until' => now()->addHours(3),
                'payload' => ['count' => $b['count'], 'place' => $b['place'], 'time' => $b['time'] ?? null]];
        }

        return $rows;
    }
}
