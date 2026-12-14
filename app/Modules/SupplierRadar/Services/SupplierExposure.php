<?php

namespace App\Modules\SupplierRadar\Services;

/**
 * Euro-Wirkung: wie viel vom Jahreseinkauf (Eingabe des Kunden) liegt bei Lieferanten in welcher Lage.
 * Reine Rechnung aus den Eingaben und der Lage – keine Schadens- oder Ausfallprognose. Lieferanten ohne Angabe zählen nicht mit
 * (sie werden als Lücke ausgewiesen, nie als 0 €).
 */
class SupplierExposure
{
    /** @param list<array<string,mixed>> $rows Zeilen aus SupplierAssessment::forUser */
    public static function summarize(array $rows): array
    {
        $by = ['critical' => 0, 'elevated' => 0, 'watch' => 0, 'stable' => 0, 'unclear' => 0];
        $top = [];
        $with = 0;
        $without = 0;
        foreach ($rows as $r) {
            if (($r['annual_spend'] ?? null) === null) {
                $without++;

                continue;
            }
            $with++;
            $lv = array_key_exists($r['level'], $by) ? $r['level'] : 'unclear';
            $by[$lv] += (int) $r['annual_spend'];
            if (in_array($lv, ['critical', 'elevated'], true)) {
                $top[] = ['id' => $r['id'], 'name' => $r['name'], 'country_name' => $r['country_name'], 'level' => $lv, 'spend' => (int) $r['annual_spend']];
            }
        }
        usort($top, fn ($a, $b) => $b['spend'] <=> $a['spend']);
        $total = array_sum($by);

        return ['by' => $by, 'total' => $total, 'at_risk' => $by['critical'] + $by['elevated'], 'pct' => $total > 0 ? ($by['critical'] + $by['elevated']) / $total : null,
            'with' => $with, 'without' => $without, 'top' => array_slice($top, 0, 5)];
    }

    public static function eur(int|float $v): string
    {
        return $v >= 1e6 ? number_format($v / 1e6, 1, ',', '.').' Mio. €' : number_format($v, 0, ',', '.').' €';
    }
}
