<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Product;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Eurostat Comext: österreichische Importwerte (EUR) je HS-Code, Monat und Partnerland.
 * Je HS-Code und Monat eine Beobachtung (Gesamtwert aller Länder-Partner), die Anteile je Partner im payload.
 * Der HHI und die Wahl des jüngsten vollständigen Monats gehören in die Risikoberechnung, nicht hierher.
 * Aggregate (EU27_EXTRA …) und nicht zugeordnete Sammelcodes (Q…) zählen nicht als Land.
 */
class ComextImportsCollector implements Collector
{
    public function collect(): array
    {
        $codes = Product::whereNotNull('hs_code')->distinct()->pluck('hs_code')->all();
        if ($codes === []) {
            throw new RuntimeException('Comext: keine HS-Codes vorhanden (Stammdaten nicht importiert?)');
        }

        $url = config('freshradar.sources.comext_imports.url');
        $since = now()->subMonths(26)->format('Y-m');
        $rows = [];
        foreach (config('markets.markets') as $market => $profile) {
            if (empty($profile['comext_reporter'])) {
                continue;   // z. B. Schweiz: kein EU-Meldeland → bleibt Datenlücke mit Grund
            }
            try {
                array_push($rows, ...$this->marketRows($market, $profile['comext_reporter'], $codes, $url, $since));
            } catch (Throwable $e) {
                // Österreich ist Pflicht; ein anderer Markt darf ausfallen, ohne die übrigen zu blockieren (dort bleibt „Datenlücke“).
                if ($market === config('markets.default', 'AT')) {
                    throw $e;
                }
            }
        }

        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function marketRows(string $market, string $reporter, array $codes, string $url, string $since): array
    {
        $rows = [];
        $ok = 0;

        foreach (array_chunk($codes, 8) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url, $since, $reporter) {
                foreach ($chunk as $code) {
                    $pool->as($code)->timeout(60)->get($url, [
                        'format' => 'JSON', 'reporter' => $reporter, 'product' => $code, 'flow' => 1,
                        'indicators' => 'VALUE_IN_EUROS', 'freq' => 'M', 'sinceTimePeriod' => $since,
                    ]);
                }
            });

            foreach ($chunk as $code) {
                $base = ['market' => $market, 'subject_type' => 'hs', 'subject_key' => $code, 'metric' => 'import_value_eur'];
                try {
                    $res = $responses[$code] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $months = $this->months($res->json());
                    if ($months === []) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine Importe für diesen HS-Code gemeldet'];
                    }
                    foreach ($months as $period => $partners) {
                        $rows[] = $base + [
                            'period' => $period,
                            'value' => array_sum($partners),
                            'payload' => ['partners' => $partners, 'partner_count' => count($partners)],
                        ];
                    }
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }

        if ($ok === 0) {
            throw new RuntimeException('Comext: kein HS-Code abrufbar');
        }

        return array_merge($rows, $this->quantities($market, $reporter, $codes, $url, $since));
    }

    /**
     * Importmengen (100 kg) je HS-Code und Monat für den heimischen Angebotsanteil. Best effort: scheitert die Mengenabfrage,
     * bleibt der Wertabruf gültig und die Menge wird als Datenlücke geführt (nie als 0).
     *
     * @return list<array<string,mixed>>
     */
    private function quantities(string $market, string $reporter, array $codes, string $url, string $since): array
    {
        $rows = [];
        foreach (array_chunk($codes, 8) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url, $since, $reporter) {
                foreach ($chunk as $code) {
                    $pool->as($code)->timeout(60)->get($url, [
                        'format' => 'JSON', 'reporter' => $reporter, 'product' => $code, 'flow' => 1,
                        'indicators' => 'QUANTITY_IN_100KG', 'freq' => 'M', 'sinceTimePeriod' => $since,
                    ]);
                }
            });
            foreach ($chunk as $code) {
                $base = ['market' => $market, 'subject_type' => 'hs', 'subject_key' => $code, 'metric' => 'import_quantity_100kg'];
                try {
                    $res = $responses[$code] ?? null;
                    if ($res instanceof Throwable || $res === null || ! $res->successful()) {
                        throw new RuntimeException($res instanceof Throwable || $res === null ? 'keine Antwort' : 'HTTP '.$res->status());
                    }
                    $months = $this->months($res->json());
                    if ($months === []) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine Importmenge gemeldet'];
                    }
                    foreach ($months as $period => $partners) {
                        $rows[] = $base + ['period' => $period, 'value' => array_sum($partners)];
                    }
                } catch (Throwable $e) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Mengenabruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }

        return $rows;
    }

    /** @return array<string,array<string,float>> Monat => [Partner => Wert] */
    public function months(array $json): array
    {
        $months = [];
        foreach (JsonStat::rows($json) as $r) {
            $partner = $r['dims']['partner'] ?? '';
            if (! preg_match('/^[A-Z]{2}$/', $partner) || str_starts_with($partner, 'Q')) {
                continue;
            }
            $months[$r['dims']['time']][$partner] = $r['value'];
        }
        ksort($months);

        return $months;
    }
}
