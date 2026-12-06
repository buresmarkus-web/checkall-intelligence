<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Wechselkurse (EZB-Referenzkurse über Frankfurter), Basis EUR.
 * Speichert für jede gemeldete Währung den aktuellen Kurs und den Kurs von vor 30 Tagen.
 * Währungen ohne EZB-Kurs tauchen nicht auf – für sie gibt es später eine Datenlücke, nie eine 0.
 */
class FrankfurterCollector implements Collector
{
    public function collect(): array
    {
        $base = rtrim(config('freshradar.sources.fx.url'), '/');
        $now = $this->fetch("$base/latest");
        $past = $this->fetch($base.'/'.now()->subDays(30)->toDateString());

        $rows = [];
        foreach ([['fx_rate_eur', $now], ['fx_rate_eur_30d', $past]] as [$metric, $set]) {
            foreach ($set['rates'] as $currency => $rate) {
                $rows[] = [
                    'subject_type' => 'currency',
                    'subject_key' => strtoupper($currency),
                    'metric' => $metric,
                    'period' => $set['date'],
                    'value' => (float) $rate,
                ];
            }
        }

        return $rows;
    }

    /** @return array{date:string,rates:array<string,float>} */
    private function fetch(string $url): array
    {
        $r = Http::timeout(20)->retry(2, 1500, throw: false)->get($url, ['base' => 'EUR']);
        if (! $r->successful()) {
            throw new RuntimeException('Wechselkurse: HTTP '.$r->status());
        }
        $date = $r->json('date');
        $rates = $r->json('rates');
        if (! is_string($date) || ! is_array($rates) || $rates === []) {
            throw new RuntimeException('Wechselkurse: unerwartetes Format');
        }

        return ['date' => $date, 'rates' => $rates];
    }
}
