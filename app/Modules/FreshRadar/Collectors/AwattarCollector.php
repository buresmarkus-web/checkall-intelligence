<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Strompreis Österreich (EPEX Spot Day-Ahead über aWATTar), EUR/MWh.
 * power_ahead_avg = Schnitt der kommenden Stunden, power_7d_avg = Schnitt der letzten 7 Tage.
 */
class AwattarCollector implements Collector
{
    public function collect(): array
    {
        $url = config('freshradar.sources.awattar.url');
        $nowMs = now()->getTimestamp() * 1000;
        $ahead = $this->prices($url, []);
        $upcoming = array_filter($ahead, fn ($p) => $p['end'] > $nowMs);
        $past = $this->prices($url, ['start' => $nowMs - 7 * 86400000, 'end' => $nowMs]);

        if ($upcoming === [] || $past === []) {
            throw new RuntimeException('Strompreis: keine Preise für Vorschau oder Rückblick geliefert');
        }

        $period = now('Europe/Vienna')->toDateString();
        $avg = fn (array $set) => round(array_sum(array_column($set, 'price')) / count($set), 2);

        return [
            ['subject_type' => 'market', 'subject_key' => 'AT', 'metric' => 'power_ahead_avg', 'period' => $period,
                'value' => $avg($upcoming), 'payload' => ['hours' => count($upcoming), 'unit' => 'EUR/MWh']],
            ['subject_type' => 'market', 'subject_key' => 'AT', 'metric' => 'power_7d_avg', 'period' => $period,
                'value' => $avg($past), 'payload' => ['hours' => count($past), 'unit' => 'EUR/MWh']],
        ];
    }

    /** @return list<array{end:int,price:float}> */
    private function prices(string $url, array $query): array
    {
        $r = Http::timeout(20)->retry(2, 1500, throw: false)->get($url, $query);
        if (! $r->successful()) {
            throw new RuntimeException('Strompreis: HTTP '.$r->status());
        }
        $data = $r->json('data');
        if (! is_array($data)) {
            throw new RuntimeException('Strompreis: unerwartetes Format (Feld "data" fehlt)');
        }

        $out = [];
        foreach ($data as $p) {
            if (isset($p['end_timestamp'], $p['marketprice']) && is_numeric($p['marketprice'])) {
                $out[] = ['end' => (int) $p['end_timestamp'], 'price' => (float) $p['marketprice']];
            }
        }

        return $out;
    }
}
