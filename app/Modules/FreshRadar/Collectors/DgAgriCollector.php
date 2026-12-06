<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Product;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * DG AGRI (EU-Kommission): amtliche Obst-/Gemüsepreise je Sorte und Mitgliedstaat.
 * Abgefragt wird je Sorte Österreich und – falls EU-Mitgliedstaat – das Herkunftsland der Importregion.
 * Meldet ein Mitgliedstaat keine Preise (HTTP 404), ist das eine Datenlücke mit Grund, kein Fehler.
 * Referenz, nicht im Score. Das Gateway bricht TLS ab, wenn Kompression angeboten wird: Accept-Encoding leer.
 */
class DgAgriCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.dg_agri');
        $pairs = [];
        foreach (Product::with('regionImport')->whereNotNull('dg_agri_name')->get() as $p) {
            $pairs["{$p->key}:AT"] = [$p->dg_agri_name, 'AT'];
            $r = $p->regionImport;
            if ($r && $r->eu && $r->country_iso2 !== 'AT') {
                $pairs["{$p->key}:{$r->country_iso2}"] = [$p->dg_agri_name, $cfg['country_codes'][$r->country_iso2] ?? $r->country_iso2];
            }
        }
        if ($pairs === []) {
            throw new RuntimeException('DG AGRI: keine Sorten mit DG-AGRI-Namen (Stammdaten nicht importiert?)');
        }

        $years = now()->year.','.(now()->year - 1);
        $rows = [];
        $ok = 0;
        foreach (array_chunk($pairs, 6, true) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $cfg, $years) {
                foreach ($chunk as $key => [$name, $code]) {
                    $pool->as($key)->withHeaders(['Accept-Encoding' => ''])->timeout(60)->get($cfg['url'], [
                        'memberStateCodes' => $code, 'years' => $years, 'products' => $name,
                    ]);
                }
            });
            foreach ($chunk as $key => [$name, $code]) {
                $base = ['subject_type' => 'product_country', 'subject_key' => $key, 'metric' => 'dgagri_price'];
                try {
                    $res = $responses[$key] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if ($res->status() === 404) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Mitgliedstaat meldet für diese Sorte keine Preise'];
                        $ok++;

                        continue;
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $series = $this->series($res->json(), $cfg['stage_priority']);
                    if ($series === []) {
                        $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Mitgliedstaat meldet für diese Sorte keine Preise'];
                    }
                    foreach (array_slice($series, 0, 3, true) as $period => $s) {
                        $rows[] = $base + ['period' => $period, 'value' => $s['value'], 'payload' => $s];
                    }
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('DG AGRI: kein Abruf erfolgreich');
        }

        return $rows;
    }

    /**
     * Je Zeitraum der Preis der bevorzugten Handelsstufe (Mittel über Sorten/Meldestellen), neueste zuerst.
     *
     * @return array<string,array{value:float,stage:string,unit:?string,stages:array<string,float>}>
     */
    public function series(mixed $body, array $stagePriority): array
    {
        if (! is_array($body)) {
            throw new RuntimeException('unerwartetes Format');
        }
        $byPeriod = [];
        foreach ($body as $e) {
            if (! isset($e['price'], $e['year'], $e['period'])) {
                continue;
            }
            $price = (float) str_replace(['€', ','], ['', '.'], (string) $e['price']);
            $key = sprintf('%04d-%s%02d', $e['year'], ($e['periodType'] ?? 'Month') === 'Week' ? 'W' : '', $e['period']);
            $stage = (string) ($e['productStage'] ?? '?');
            $byPeriod[$key]['sum'][$stage] = ($byPeriod[$key]['sum'][$stage] ?? 0) + $price;
            $byPeriod[$key]['n'][$stage] = ($byPeriod[$key]['n'][$stage] ?? 0) + 1;
            $byPeriod[$key]['unit'] = $e['unit'] ?? null;
        }
        krsort($byPeriod);
        $out = [];
        foreach ($byPeriod as $period => $d) {
            $stages = [];
            foreach ($d['sum'] as $stage => $sum) {
                $stages[$stage] = round($sum / $d['n'][$stage], 2);
            }
            $use = null;
            foreach ($stagePriority as $s) {
                if (isset($stages[$s])) {
                    $use = $s;
                    break;
                }
            }
            $use ??= array_key_first($stages);
            $out[$period] = ['value' => $stages[$use], 'stage' => $use, 'unit' => $d['unit'], 'stages' => $stages];
        }

        return $out;
    }
}
