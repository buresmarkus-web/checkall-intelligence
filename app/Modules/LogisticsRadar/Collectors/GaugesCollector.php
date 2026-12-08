<?php

namespace App\Modules\LogisticsRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PEGELONLINE (Wasser- und Schifffahrtsverwaltung des Bundes): Wasserstand je Pegel an Rhein und Donau mit Kennwerten und Einstufung der Verwaltung.
 * Ein Pegel ohne aktuellen Messwert ist eine Datenlücke. Österreichische Donau-Pegel (via donau) werden nur angezeigt, nie bewertet (keine Einstufung vorhanden).
 */
class GaugesCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.pegelonline');
        $rows = [];
        $okWaters = 0;
        foreach (config('logistics.gauges') as $water => $gauges) {
            $base = fn (string $k) => ['subject_type' => 'gauge', 'subject_key' => $k, 'metric' => 'water_level_cm'];
            try {
                $r = Http::timeout(40)->retry(2, 2000, throw: false)->get($cfg['url'], ['waters' => $water, 'includeTimeseries' => 'true', 'includeCurrentMeasurement' => 'true', 'includeCharacteristicValues' => 'true']);
                if (! $r->successful() || ! is_array($r->json())) {
                    throw new RuntimeException('HTTP '.$r->status());
                }
                $found = collect($r->json())->keyBy('shortname');
                foreach ($gauges as $short => $g) {
                    [$label, $scored] = $g;
                    [$lat, $lon] = [$g[2] ?? null, $g[3] ?? null];
                    $rows[] = $this->row($base($water.'|'.$short), $found->get($short), $water, $label, $scored, $lat, $lon);
                }
                $okWaters++;
            } catch (\Throwable $e) {
                foreach ($gauges as $short => $_) {
                    $rows[] = $base($water.'|'.$short) + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($okWaters === 0) {
            throw new RuntimeException('PEGELONLINE: kein Gewässer abrufbar');
        }

        return $rows;
    }

    /** @param array<string,mixed>|null $station */
    private function row(array $base, ?array $station, string $water, string $label, bool $scored, ?float $lat = null, ?float $lon = null): array
    {
        $w = collect($station['timeseries'] ?? [])->firstWhere('shortname', 'W');
        $cm = $w['currentMeasurement'] ?? null;
        if (! $station || ! $cm || ! is_numeric($cm['value'] ?? null)) {
            return $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => $station ? 'kein aktueller Messwert' : 'Pegel in der Quelle nicht gefunden'];
        }
        $ts = \Illuminate\Support\Carbon::parse($cm['timestamp']);
        if ($ts->lt(now()->subHours(6))) {
            return $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Messwert älter als 6 Stunden ('.$ts->timezone('Europe/Vienna')->format('d.m.Y H:i').')'];
        }
        $cv = collect($w['characteristicValues'] ?? [])->pluck('value', 'shortname');

        return $base + ['period' => $ts->format('Y-m-d\TH:i'), 'value' => (float) $cm['value'], 'payload' => [
            'water' => $water, 'name' => $label, 'km' => $station['km'] ?? null, 'lat' => $station['latitude'] ?? $lat, 'lon' => $station['longitude'] ?? $lon,
            'scored' => $scored, 'state' => $cm['stateMnwMhw'] ?? 'unknown', 'state_hw' => $cm['stateNswHsw'] ?? 'unknown',
            'glw' => $cv->get('GlW'), 'mnw' => $cv->get('MNW'), 'timestamp' => $ts->toIso8601String(),
        ]];
    }
}
