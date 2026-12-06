<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Product;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Eurostat apro_cpsh1: österreichische Erntemenge je Kultur und Jahr (1.000 t, EU-Standardfeuchte).
 * Gemeldete 0 t ist ein echter Wert (Plausibilitätsprüfung Anbau). Keine Meldung = Datenlücke mit Grund.
 */
class CropProductionCollector implements Collector
{
    public function collect(): array
    {
        $codes = Product::whereNotNull('culture_code')->distinct()->pluck('culture_code')->all();
        if ($codes === []) {
            throw new RuntimeException('Erntemengen: keine Kulturcodes vorhanden (Stammdaten nicht importiert?)');
        }

        $url = config('freshradar.sources.apro_crops.url');
        $rows = [];
        $ok = 0;

        foreach (array_chunk($codes, 8) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url) {
                foreach ($chunk as $code) {
                    $pool->as($code)->timeout(45)->get($url, [
                        'format' => 'JSON', 'geo' => 'AT', 'crops' => $code, 'strucpro' => 'HPRD_HUMD_EU_THS_T',
                        'sinceTimePeriod' => now()->subYears(12)->format('Y'),
                    ]);
                }
            });

            foreach ($chunk as $code) {
                $base = ['subject_type' => 'crop', 'subject_key' => $code, 'metric' => 'at_harvest_thousand_t'];
                try {
                    $res = $responses[$code] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if ($res->status() === 404) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine AT-Erntemenge für diese Kultur gemeldet'];
                        $ok++;

                        continue;
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $found = 0;
                    foreach (JsonStat::rows($res->json()) as $r) {
                        $rows[] = $base + ['period' => $r['dims']['time'], 'value' => $r['value']];
                        $found++;
                    }
                    if ($found === 0) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine AT-Erntemenge für diese Kultur gemeldet'];
                    }
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }

        if ($ok === 0) {
            throw new RuntimeException('Erntemengen: keine Kultur abrufbar');
        }

        return $rows;
    }
}
