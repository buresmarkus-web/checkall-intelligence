<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Weltmarktpreis Bananen (IMF Primary Commodity Prices, Reihe PBANSOPUSDM, US-Dollar je Tonne, monatlich) über die CSV-Ausgabe der FRED.
 * Fehlende Monate (FRED schreibt ".") werden übersprungen = Lücke, nie 0. Referenz, nicht im Score.
 */
class BananaPriceCollector implements Collector
{
    private const MONTHS = 14;

    public function collect(): array
    {
        $r = Http::timeout(30)->retry(2, 2000, throw: false)->get(config('freshradar.sources.imf_banana.url'), ['id' => 'PBANSOPUSDM']);
        if (! $r->successful()) {
            throw new RuntimeException('Bananenpreis: HTTP '.$r->status());
        }

        return $this->parse($r->body());
    }

    /** @return list<array<string,mixed>> */
    public function parse(string $csv): array
    {
        $lines = preg_split('/\R/', trim($csv));
        if (count($lines) < 3 || ! str_contains(strtoupper($lines[0]), 'PBANSOPUSDM')) {
            throw new RuntimeException('Bananenpreis: unerwartetes Format (Spalte PBANSOPUSDM fehlt)');
        }
        $rows = [];
        foreach (array_slice($lines, 1) as $line) {
            [$date, $val] = array_pad(explode(',', $line, 2), 2, '');
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! is_numeric($val)) {
                continue;
            }
            $rows[] = ['subject_type' => 'commodity', 'subject_key' => 'banana', 'metric' => 'banana_usd_per_t',
                'period' => substr($date, 0, 7), 'value' => round((float) $val, 1)];
        }
        $rows = array_slice($rows, -self::MONTHS);
        if (count($rows) < 2) {
            throw new RuntimeException('Bananenpreis: weniger als 2 Monate lesbar');
        }

        return $rows;
    }
}
