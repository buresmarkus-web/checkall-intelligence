<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * GDACS: nur Alarmstufe Orange/Rot und laufende Ereignisse (iscurrent = true oder Ende nicht länger als 2 Tage her).
 * Je Ereignis und betroffenem Land eine Beobachtung; Wert = Orange 1, Rot 2.
 * Kein laufendes Ereignis ist ein gültiges Ergebnis (Quelle erreichbar), keine Datenlücke.
 */
class GdacsCollector implements Collector
{
    public function collect(): array
    {
        // Mit Zeitfenster (30 Tage) antwortet der Dienst deutlich schneller und kleiner (≈ 5 s statt ≈ 15 s; ohne Fenster kam es zu Zeitüberschreitungen).
        // Langlaufende Ereignisse (z. B. Dürre seit Jahren) überlappen das Fenster und sind weiter dabei.
        $response = Http::timeout(60)->retry(3, 3000, throw: false)
            ->get(config('freshradar.sources.gdacs.url'), [
                'alertlevel' => 'Orange;Red',
                'eventlist' => 'EQ;TC;FL;VO;DR;WF',
                'fromdate' => now()->subDays(30)->toDateString(),
                'todate' => now()->addDay()->toDateString(),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('GDACS: HTTP '.$response->status());
        }

        $features = $response->json('features');
        if (! is_array($features)) {
            throw new RuntimeException('GDACS: unerwartetes Format (Feld "features" fehlt)');
        }

        $rows = [];
        foreach ($features as $feature) {
            $p = $feature['properties'] ?? [];
            $level = $p['alertlevel'] ?? null;
            // Das Feld „iscurrent“ der Quelle ist unzuverlässig (steht auch bei laufenden Ereignissen auf „false“, geprüft 10.12.2026).
            // Deshalb gilt ein Ereignis als laufend, wenn es als aktuell markiert ist ODER sein Ende höchstens 2 Tage zurückliegt bzw. in der Zukunft liegt.
            $end = ! empty($p['todate']) ? Carbon::parse($p['todate']) : null;
            $current = filter_var($p['iscurrent'] ?? false, FILTER_VALIDATE_BOOLEAN) || ($end !== null && $end->gte(now()->subDays(2)->startOfDay()));
            if (! $current || ! in_array($level, ['Orange', 'Red'], true)) {
                continue;
            }
            $period = ($p['eventtype'] ?? '?').'-'.($p['eventid'] ?? '?');
            foreach ($p['affectedcountries'] ?? [] as $country) {
                if (empty($country['iso2'])) {
                    continue;
                }
                $rows[] = [
                    'subject_type' => 'country',
                    'subject_key' => strtoupper($country['iso2']),
                    'metric' => 'gdacs_alert',
                    'period' => $period,
                    'value' => $level === 'Red' ? 2.0 : 1.0,
                    'valid_until' => ! empty($p['todate']) ? Carbon::parse($p['todate'])->endOfDay() : null,
                    'payload' => [
                        'name' => $p['name'] ?? null,
                        'eventtype' => $p['eventtype'] ?? null,
                        'alertlevel' => $level,
                        'from' => $p['fromdate'] ?? null,
                        'to' => $p['todate'] ?? null,
                        'report' => $p['url']['report'] ?? null,
                    ],
                ];
            }
        }

        return $rows;
    }
}
