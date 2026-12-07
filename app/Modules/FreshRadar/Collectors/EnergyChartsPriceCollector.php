<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Strompreis Day-Ahead je Marktgebiet (Energy-Charts, Fraunhofer ISE; Daten der Bundesnetzagentur | SMARD.de, CC BY 4.0), EUR/MWh.
 * Für die Märkte, die nicht über aWATTar laufen (Deutschland: Zone DE-LU, Schweiz: CH).
 * power_ahead_avg = Schnitt der noch kommenden Viertelstunden, power_7d_avg = Schnitt der letzten 7 Tage – wie bei aWATTar.
 */
class EnergyChartsPriceCollector implements Collector
{
    public function collect(): array
    {
        $url = config('freshradar.sources.energy_charts.url');
        $rows = [];
        $errors = [];
        foreach (config('markets.markets') as $market => $profile) {
            if (($profile['power']['source'] ?? null) !== 'energy_charts') {
                continue;
            }
            try {
                array_push($rows, ...$this->market($market, $profile['power']['zone'], $url));
            } catch (\Throwable $e) {
                $errors[] = "$market: ".$e->getMessage();
            }
        }
        if ($rows === []) {
            throw new RuntimeException('Strompreis (Energy-Charts): '.($errors ? implode('; ', $errors) : 'kein Markt konfiguriert'));
        }

        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function market(string $market, string $zone, string $url): array
    {
        $r = Http::timeout(30)->retry(2, 1500, throw: false)->get($url, [
            'bzn' => $zone, 'start' => now('UTC')->subDays(7)->toDateString(), 'end' => now('UTC')->addDay()->toDateString(),
        ]);
        if (! $r->successful()) {
            throw new RuntimeException("HTTP {$r->status()}");
        }
        $ts = $r->json('unix_seconds');
        $price = $r->json('price');
        if (! is_array($ts) || ! is_array($price) || count($ts) !== count($price)) {
            throw new RuntimeException('unerwartetes Format (unix_seconds/price fehlen)');
        }

        $now = now()->getTimestamp();
        $ahead = $past = [];
        foreach ($ts as $i => $t) {
            if ($price[$i] === null) {
                continue;   // Lücke bleibt Lücke
            }
            if ($t >= $now) {
                $ahead[] = (float) $price[$i];
            } elseif ($t >= $now - 7 * 86400) {
                $past[] = (float) $price[$i];
            }
        }
        if ($ahead === [] || $past === []) {
            throw new RuntimeException('keine Preise für Vorschau oder Rückblick');
        }

        $period = now('Europe/Vienna')->toDateString();
        $avg = fn (array $v) => round(array_sum($v) / count($v), 2);

        return [
            ['market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'power_ahead_avg', 'period' => $period,
                'value' => $avg($ahead), 'payload' => ['slots' => count($ahead), 'unit' => 'EUR/MWh', 'zone' => $zone]],
            ['market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'power_7d_avg', 'period' => $period,
                'value' => $avg($past), 'payload' => ['slots' => count($past), 'unit' => 'EUR/MWh', 'zone' => $zone]],
        ];
    }
}
