<?php

namespace App\Modules\EconomyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use RuntimeException;

/** Eurostat Konjunktursignale (Produktion, Einzelhandel, Vertrauen) für AT, DE, CH. Fehlt ein Land in einem Datensatz (z. B. Umfragen der Schweiz): Datenlücke. */
class EconomyCollector implements Collector
{
    public function collect(): array
    {
        $rows = [];
        $ok = 0;
        $eu = new Eurostat;
        foreach (config('economy.indicators') as $key => $ind) {
            try {
                $series = $eu->series($ind['dataset'], ['geo' => ['AT', 'DE', 'CH']] + $ind['filters']);
                $ok++;
            } catch (\Throwable $e) {
                $series = null;
                $err = $e->getMessage();
            }
            foreach (['AT', 'DE', 'CH'] as $geo) {
                $base = ['market' => $geo, 'subject_type' => 'indicator', 'subject_key' => $key, 'metric' => 'monthly_series'];
                $s = $series["$geo|"] ?? [];
                if (count($s) < 2) {
                    $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => $series === null ? 'Abruf fehlgeschlagen: '.$err : 'Keine Reihe für dieses Land in der Quelle'];

                    continue;
                }
                $rows[] = $base + ['period' => (string) array_key_last($s), 'value' => end($s), 'payload' => ['points' => array_map(fn ($m, $v) => [$m, $v], array_keys($s), array_values($s)), 'kind' => $ind['kind']]];
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('Eurostat Konjunktur: kein Datensatz abrufbar');
        }

        return $rows;
    }
}
