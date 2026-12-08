<?php

namespace App\Modules\EnergyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EnergyRadar: Importabhängigkeit je Energieträger (Eurostat nrg_ind_id, jährlich, in % des Bruttoinlandsverbrauchs): Erdgas und Öl.
 * Österreich und Deutschland; die Schweiz meldet Eurostat nicht → Datenlücke mit Grund. Werte über 100 % (Lagerabbau/Export) bleiben, wie gemeldet.
 */
class EnergyDependencyCollector implements Collector
{
    /** Eurostat-Energieträger => unser Schlüssel */
    public const SIEC = ['G3000' => 'gas', 'O4000XBIO' => 'oel'];

    public const MARKETS = ['AT' => 'AT', 'DE' => 'DE'];

    public function collect(): array
    {
        $url = config('freshradar.sources.eurostat_energy_dep.url');
        $r = Http::timeout(45)->retry(2, 2000, throw: false)->get($url.'?format=JSON&lang=EN&unit=PC&sinceTimePeriod='.(now()->year - 5).'&'.
            collect(self::MARKETS)->map(fn ($g) => "geo=$g")->implode('&').'&'.collect(array_keys(self::SIEC))->map(fn ($s) => "siec=$s")->implode('&'));
        if (! $r->successful()) {
            throw new RuntimeException('Eurostat Importabhängigkeit: HTTP '.$r->status());
        }
        $rows = $this->parse($r->json() ?? []);
        $rows[] = $this->gap('CH', 'gas', 'Eurostat veröffentlicht diese Kennzahl nicht für die Schweiz');
        $rows[] = $this->gap('CH', 'oel', 'Eurostat veröffentlicht diese Kennzahl nicht für die Schweiz');

        return $rows;
    }

    /** @return list<array<string,mixed>> */
    public function parse(array $js): array
    {
        $dims = $js['id'] ?? [];
        if (! in_array('siec', $dims, true) || ! in_array('geo', $dims, true) || ! in_array('time', $dims, true) || ! isset($js['value'], $js['size'])) {
            throw new RuntimeException('Eurostat Importabhängigkeit: unerwartetes Format');
        }
        $idx = fn (string $d) => array_flip(array_keys($js['dimension'][$d]['category']['index']));
        $stride = [];
        $acc = 1;
        foreach (array_reverse($dims) as $d) {
            $stride[$d] = $acc;
            $acc *= $js['size'][array_search($d, $dims, true)];
        }
        $siecs = array_keys($js['dimension']['siec']['category']['index']);
        $geos = array_keys($js['dimension']['geo']['category']['index']);
        $times = array_keys($js['dimension']['time']['category']['index']);
        $rows = [];
        foreach (self::MARKETS as $market => $geo) {
            foreach (self::SIEC as $siec => $key) {
                $si = array_search($siec, $siecs, true);
                $gi = array_search($geo, $geos, true);
                $found = null;
                if ($si !== false && $gi !== false) {
                    foreach (array_reverse($times, true) as $ti => $year) {
                        $v = $js['value'][(string) ($si * $stride['siec'] + $gi * $stride['geo'] + $ti * $stride['time'])] ?? null;
                        if ($v !== null && is_numeric($v)) {
                            $found = [$year, (float) $v];
                            break;
                        }
                    }
                }
                $rows[] = $found
                    ? ['market' => $market, 'subject_type' => 'energy_dependency', 'subject_key' => $key, 'metric' => 'import_dependency_pct', 'period' => $found[0], 'value' => round($found[1], 1)]
                    : $this->gap($market, $key, 'Eurostat meldet keinen Wert');
            }
        }

        return $rows;
    }

    private function gap(string $market, string $key, string $why): array
    {
        return ['market' => $market, 'subject_type' => 'energy_dependency', 'subject_key' => $key, 'metric' => 'import_dependency_pct', 'period' => 'aktuell',
            'value' => null, 'status' => 'gap', 'gap_reason' => $why];
    }
}
