<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Risk\Labels;

/** Regionen-Sicht: Wie viele Sorten hängen an welchem Herkunftsland, und wie ist dort die Lage? (Klumpenrisiko) */
class RegionBoard
{
    private const WORSE = ['critical' => 4, 'elevated' => 3, 'watch' => 2, 'unclear' => 1, 'stable' => 0];

    public function __construct(private DecisionBoard $board)
    {
    }

    /** @return list<array<string,mixed>> nach Klumpen, Lage und Sortenzahl geordnet */
    public function countries(): array
    {
        $min = (int) config('freshradar_methodik.regions.cluster_min_products', 5);
        $by = [];
        foreach ($this->board->rows() as $x) {
            $reg = $x['r']['region'] ?? null;
            $iso = $reg['country'] ?? null;
            if ($iso === null) {
                continue;   // ohne Herkunft keine Zuordnung – bewusst nicht in einen Sammeltopf gelegt
            }
            $by[$iso]['iso'] = $iso;
            $by[$iso]['name'] = $reg['country_name'] ?? $iso;
            $by[$iso]['regions'][$reg['label']] = true;
            $by[$iso]['products'][] = $x;
        }

        $out = [];
        foreach ($by as $c) {
            $levels = collect($c['products'])->map(fn ($x) => $x['r']['level'] ?? 'unclear');
            $worst = $levels->sortByDesc(fn ($l) => self::WORSE[$l] ?? 1)->first();
            $count = count($c['products']);
            $out[] = [
                'iso' => $c['iso'], 'flag' => Labels::flag($c['iso']), 'name' => $c['name'], 'regions' => array_keys($c['regions']),
                'count' => $count, 'worst' => $worst, 'levels' => $levels->countBy()->all(),
                'high_impact' => collect($c['products'])->filter(fn ($x) => ($x['r']['impact']['level'] ?? '') === 'high')->count(),
                'cluster' => $count >= $min, 'min' => $min,
                'signal' => $levels->contains(fn ($l) => in_array($l, ['watch', 'elevated', 'critical'], true)),
                'products' => collect($c['products'])->sortBy(fn ($x) => $x['product']->name_de)->values()->all(),
            ];
        }
        usort($out, fn ($a, $b) => [$b['cluster'], self::WORSE[$b['worst']] ?? 1, $b['count']] <=> [$a['cluster'], self::WORSE[$a['worst']] ?? 1, $a['count']]);

        return $out;
    }
}
