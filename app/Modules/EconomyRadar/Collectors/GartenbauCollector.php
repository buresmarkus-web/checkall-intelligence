<?php

namespace App\Modules\EconomyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gartenbau: (1) Einfuhr von Schnittblumen, lebenden Pflanzen und Blumenzwiebeln je Meldeland (AT, DE) und Herkunftsland – Eurostat Comext (DS-045409), Wert in Euro, monatlich;
 * (2) Erzeugerpreisindex Düngemittel (sts_inppd_m, NACE C2015) für AT, DE, CH. Fehlt eine Reihe, wird eine Datenlücke gespeichert – nie 0.
 * Die Schweiz ist kein EU-Meldeland: Datenlücke mit Grund. Schlägt die Quelle komplett fehl, schlägt der Lauf sichtbar fehl.
 */
class GartenbauCollector implements Collector
{
    private const COMEXT = 'https://ec.europa.eu/eurostat/api/comext/dissemination/statistics/1.0/data/DS-045409';

    public function collect(): array
    {
        $rows = [];
        $errors = [];
        $ok = 0;
        $since = now()->subMonths((int) config('gartenbau.months'))->format('Y-m');
        $partners = array_merge(['WORLD'], config('gartenbau.partners'));
        foreach (config('gartenbau.reporters') as $market => $reporter) {
            foreach (config('gartenbau.products') as $hs => $name) {
                try {
                    $series = $this->comext($reporter, $hs, $partners, $since);
                    $ok++;
                } catch (\Throwable $e) {
                    $errors[] = $e->getMessage();
                    $rows[] = $this->gap($market, 'trade', "$hs|WORLD", 'import_eur', 'Abruf fehlgeschlagen: '.$e->getMessage());

                    continue;
                }
                if (($series['WORLD'] ?? []) === []) {
                    $rows[] = $this->gap($market, 'trade', "$hs|WORLD", 'import_eur', 'Keine Einfuhrdaten für dieses Meldeland und diese Ware in der Quelle');

                    continue;
                }
                foreach ($partners as $p) {
                    $s = $series[$p] ?? [];
                    if (count($s) < 2) {
                        continue;   // kein Eintrag: für dieses Herkunftsland liegen keine Meldungen vor (nicht „0“)
                    }
                    $rows[] = ['market' => $market, 'subject_type' => 'trade', 'subject_key' => "$hs|$p", 'metric' => 'import_eur', 'period' => (string) array_key_last($s), 'value' => end($s),
                        'payload' => ['points' => array_map(fn ($m, $v) => [$m, $v], array_keys($s), array_values($s))]];
                }
            }
        }
        foreach (array_diff(['AT', 'DE', 'CH'], array_keys(config('gartenbau.reporters'))) as $market) {
            foreach (config('gartenbau.products') as $hs => $name) {
                $rows[] = $this->gap($market, 'trade', "$hs|WORLD", 'import_eur', 'Eurostat führt für dieses Land keine EU-Handelsdaten (kein EU-Meldeland)');
            }
        }

        try {
            $fert = (new Eurostat)->series('sts_inppd_m', ['geo' => ['AT', 'DE', 'CH'], 'nace_r2' => 'C2015', 'unit' => 'I21', 's_adj' => 'NSA', 'indic_bt' => 'PRC_PRR_DOM'], 'nace_r2');
            $ok++;
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
            $fert = [];
        }
        foreach (['AT', 'DE', 'CH'] as $geo) {
            $s = $fert["$geo|C2015"] ?? [];
            if (count($s) < 2) {
                $rows[] = $this->gap($geo, 'fertiliser', 'c2015', 'ppi_index', $fert === [] && $errors ? 'Abruf fehlgeschlagen' : 'Keine Erzeugerpreis-Reihe für Düngemittel in diesem Land in der Quelle');

                continue;
            }
            $rows[] = ['market' => $geo, 'subject_type' => 'fertiliser', 'subject_key' => 'c2015', 'metric' => 'ppi_index', 'period' => (string) array_key_last($s), 'value' => end($s),
                'payload' => ['points' => array_map(fn ($m, $v) => [$m, $v], array_keys($s), array_values($s))]];
        }
        if ($ok === 0) {
            throw new RuntimeException('Eurostat Gartenbau: '.($errors[0] ?? 'keine Daten'));
        }

        return $rows;
    }

    private function gap(string $market, string $type, string $key, string $metric, string $why): array
    {
        return ['market' => $market, 'subject_type' => $type, 'subject_key' => $key, 'metric' => $metric, 'period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => $why];
    }

    /** @return array<string,array<string,float>> Herkunft => [Monat => Wert in Euro] */
    private function comext(string $reporter, string $hs, array $partners, string $since): array
    {
        $q = ['format=JSON', 'lang=EN', 'freq=M', 'reporter='.$reporter, 'product='.$hs, 'flow=1', 'indicators=VALUE_IN_EUROS', 'sinceTimePeriod='.$since];
        foreach ($partners as $p) {
            $q[] = 'partner='.rawurlencode($p);
        }
        $r = Http::timeout(90)->retry(2, 3000, throw: false)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(self::COMEXT.'?'.implode('&', $q));
        if (! $r->successful() || ! is_array($r->json('dimension')) || ! is_array($r->json('id'))) {
            throw new RuntimeException('Eurostat Comext '.$hs.' '.$reporter.': '.($r->successful() ? 'unerwartetes Format' : 'HTTP '.$r->status()));
        }
        $d = $r->json();
        $idx = [];
        foreach ($d['dimension'] as $dim => $x) {
            $c = (array) $x['category']['index'];
            asort($c);
            $idx[$dim] = array_keys($c);
        }
        $out = [];
        foreach ((array) ($d['value'] ?? []) as $flat => $value) {
            $n = (int) $flat;
            $pos = [];
            foreach (array_reverse($d['size']) as $s) {
                $pos[] = $n % $s;
                $n = intdiv($n, $s);
            }
            $pos = array_reverse($pos);
            $key = [];
            foreach ($d['id'] as $i => $dim) {
                $key[$dim] = $idx[$dim][$pos[$i]] ?? null;
            }
            if (! is_numeric($value) || ($key['reporter'] ?? null) !== $reporter || ! isset($key['partner'], $key['time'])) {
                continue;
            }
            $out[(string) $key['partner']][(string) $key['time']] = (float) $value;
        }
        foreach ($out as &$m) {
            ksort($m);
        }

        return $out;
    }
}
