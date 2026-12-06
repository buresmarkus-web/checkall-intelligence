<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Eurostat HICP (prc_hicp_minr, COICOP 2018): Jahresveränderung der Verbraucherpreise Österreich.
 * CP0116 = Obst, CP0117 = Gemüse. Mixindex je Kategorie, nicht sortenscharf.
 * Monate ohne Wert werden nicht gespeichert (nie 0). Die Alterungsregel (> 5 Monate = Lücke) gilt in der Risikoberechnung.
 */
class HicpCollector implements Collector
{
    private const CATEGORIES = ['obst' => 'CP0116', 'gemuese' => 'CP0117'];

    public function collect(): array
    {
        $rows = [];
        foreach (self::CATEGORIES as $category => $code) {
            $r = Http::timeout(30)->retry(2, 1500, throw: false)->get(config('freshradar.sources.hicp.url'), [
                'format' => 'JSON', 'lang' => 'EN', 'geo' => 'AT', 'coicop18' => $code, 'unit' => 'RCH_A',
                'sinceTimePeriod' => now()->subMonths(18)->format('Y-m'),
            ]);
            if (! $r->successful()) {
                throw new RuntimeException("Preisindex $code: HTTP ".$r->status());
            }
            $data = $r->json();
            $found = 0;
            foreach (JsonStat::rows($data) as $row) {
                $rows[] = [
                    'subject_type' => 'category', 'subject_key' => $category, 'metric' => 'hicp_annual_rate',
                    'period' => $row['dims']['time'], 'value' => $row['value'],
                    'payload' => ['coicop18' => $code, 'label' => $data['dimension']['coicop18']['category']['label'][$code] ?? null],
                ];
                $found++;
            }
            if ($found === 0) {
                throw new RuntimeException("Preisindex $code: keine Werte geliefert");
            }
        }

        return $rows;
    }
}
