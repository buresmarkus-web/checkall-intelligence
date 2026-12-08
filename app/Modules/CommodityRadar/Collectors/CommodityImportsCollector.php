<?php

namespace App\Modules\CommodityRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use App\Modules\FreshRadar\Collectors\ComextImportsCollector;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * CommodityRadar: Herkunft der Importe je Rohstoff (Eurostat Comext, Werte in Euro, Summe der letzten 12 Monate je Herkunftsland).
 * Je Markt (Österreich, Deutschland) und Warencode eine Beobachtung. Keine Meldung = Datenlücke mit Grund, nie 0.
 * Österreich ist Pflicht (fällt es aus, ist der Lauf ein Fehler); Deutschland darf ausfallen. Die Schweiz hat eine eigene Zollstatistik (noch nicht angebunden).
 */
class CommodityImportsCollector implements Collector
{
    public function collect(): array
    {
        $codes = collect(config('commodities.items'))->pluck('hs')->flatten()->filter()->unique()->values()->all();
        $url = config('freshradar.sources.comext_commodities.url');
        $rows = [];
        foreach (config('commodities.origin.markets') as $market => $reporter) {
            try {
                array_push($rows, ...$this->market($market, $reporter, $codes, $url));
            } catch (Throwable $e) {
                if ($market === config('markets.default', 'AT')) {
                    throw $e;
                }
            }
        }

        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function market(string $market, string $reporter, array $codes, string $url): array
    {
        $months = (int) config('commodities.origin.months');
        $since = now()->subMonths($months + 3)->format('Y-m');   // etwas Spielraum: Comext meldet mit Verzug
        $parser = new ComextImportsCollector;
        $rows = [];
        $ok = 0;
        foreach (array_chunk($codes, 8) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url, $since, $reporter) {
                foreach ($chunk as $code) {
                    $pool->as($code)->timeout(60)->get($url, ['format' => 'JSON', 'reporter' => $reporter, 'product' => $code, 'flow' => 1,
                        'indicators' => 'VALUE_IN_EUROS', 'freq' => 'M', 'sinceTimePeriod' => $since]);
                }
            });
            foreach ($chunk as $code) {
                $base = ['market' => $market, 'subject_type' => 'hs_commodity', 'subject_key' => $code, 'metric' => 'import_origin'];
                try {
                    $res = $responses[$code] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $byMonth = $parser->months($res->json());
                    $byMonth = array_slice($byMonth, -$months, null, true);   // die letzten 12 gemeldeten Monate
                    $partners = [];
                    foreach ($byMonth as $m) {
                        foreach ($m as $p => $v) {
                            $partners[$p] = ($partners[$p] ?? 0) + $v;
                        }
                    }
                    $total = array_sum($partners);
                    if ($byMonth === [] || $total <= 0) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine Importe für diesen Warencode gemeldet'];
                    } else {
                        arsort($partners);
                        // Gesamtwert in Mio. Euro: Das Feld „value“ fasst nur Zahlen bis knapp 10 Milliarden (Deutschland importiert allein Gold für über 10 Mrd. €/Jahr). Die Anteile je Land stehen in Euro im payload.
                        $rows[] = $base + ['period' => array_key_last($byMonth), 'value' => round($total / 1e6, 3),
                            'payload' => ['partners' => array_map(fn ($v) => round($v, 0), $partners), 'months' => count($byMonth), 'from' => array_key_first($byMonth)]];
                    }
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($ok === 0) {
            throw new RuntimeException("Rohstoff-Herkunft ($market): kein Warencode abrufbar");
        }

        return $rows;
    }
}
