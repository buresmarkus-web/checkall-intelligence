<?php

namespace App\Modules\EconomyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use RuntimeException;

/** Eurostat Erzeugerpreise in der Industrie (sts_inpp_m): je Materialgruppe und Land (AT, DE, CH) der Monatsindex (2021 = 100). Fehlt eine Reihe, wird eine Datenlücke gespeichert – nie 0. */
class MaterialPricesCollector implements Collector
{
    public function collect(): array
    {
        $items = config('materials.items');
        $series = (new Eurostat)->series('sts_inpp_m', ['geo' => ['AT', 'DE', 'CH'], 'nace_r2' => array_column($items, 'nace'), 'unit' => 'I21', 's_adj' => 'NSA', 'indic_bt' => 'PRC_PRR'], 'nace_r2');
        if ($series === []) {
            throw new RuntimeException('Eurostat Erzeugerpreise: keine Daten geliefert');
        }
        $rows = [];
        foreach (['AT', 'DE', 'CH'] as $geo) {
            foreach ($items as $key => $it) {
                $s = $series["$geo|{$it['nace']}"] ?? [];
                $base = ['market' => $geo, 'subject_type' => 'material', 'subject_key' => $key, 'metric' => 'ppi_index'];
                if (count($s) < 2) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Keine Erzeugerpreis-Reihe für dieses Land in der Quelle'];

                    continue;
                }
                $points = array_map(fn ($m, $v) => [$m, $v], array_keys($s), array_values($s));
                $rows[] = $base + ['period' => (string) array_key_last($s), 'value' => end($s), 'payload' => ['points' => $points, 'nace' => $it['nace']]];
            }
        }

        return $rows;
    }
}
