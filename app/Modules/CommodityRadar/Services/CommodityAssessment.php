<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\CommodityRadar\Risk\CommodityEngine;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use Illuminate\Support\Carbon;

/** Baut die Eingaben der Rohstoff-Engine aus den gemessenen Werten und liefert Lage je Rohstoff und Gruppe für einen Markt. */
class CommodityAssessment
{
    public function __construct(private CommodityBoard $board) {}

    public function engine(): CommodityEngine
    {
        return new CommodityEngine(config('commodityradar_methodik'));
    }

    /**
     * @return array{items:array<string,array>,groups:array<string,array>,opportunities:list<array{key:string,name:string,text:string}>,version:string}
     */
    public function forMarket(string $market): array
    {
        $engine = $this->engine();
        $currency = config("markets.markets.$market.currency", 'EUR');
        $fxLoss = $this->fxLoss($currency);
        $climate = app(\App\Modules\FreshRadar\Services\ReferenceData::class)->climate();
        $items = [];
        $opps = [];
        foreach (config('commodities.items') as $key => $def) {
            $in = $this->input($this->board->rawUsd($key), $fxLoss) + ['events' => $this->events($key, $def['group'], $climate)];
            $r = $engine->assess($in, 'mid', $this->board->origin($market, $key));
            $items[$key] = $r + ['key' => $key, 'name' => $def['name'], 'group' => $def['group'], 'input' => $in];
            if ($r['opportunity']) {
                $opps[] = ['key' => $key, 'name' => $def['name'], 'text' => $r['opportunity']];
            }
        }

        return ['items' => $items, 'groups' => $this->groups($items), 'opportunities' => $opps, 'version' => config('commodityradar_methodik.version')];
    }

    /**
     * „Meine Rohstoffe“ eines Benutzers: je Rohstoff Lage, Handlung (mit der Wichtigkeit aus seinem Kostenanteil), Preisänderung und rechnerische Wirkung.
     * Wirkung = Kostenanteil × Preisänderung zum Vormonat in der Währung des Marktes – nur mit den Angaben des Kunden, keine Prognose.
     *
     * @param  array<string,array>  $lage  Ergebnis von forMarket()['items']
     * @param  array<string,array>  $prices  Ergebnis von CommodityBoard::items()
     * @return array{rows:list<array>,share_sum:float,effect_sum:?float,effect_complete:bool}
     */
    public function mine(int $userId, array $lage, array $prices): array
    {
        $engine = $this->engine();
        $rows = [];
        $shareSum = 0.0;
        $effect = 0.0;
        $complete = true;
        foreach (CommodityWatch::where('user_id', $userId)->orderBy('id')->get() as $w) {
            if (! isset($lage[$w->commodity])) {
                continue;   // Rohstoff gibt es nicht mehr in der Liste
            }
            $l = $lage[$w->commodity];
            $p = $prices[$w->commodity] ?? null;
            $impact = $engine->impactFromShare($w->cost_share);
            $m1 = $p && ! $p['gap'] ? $p['m1'] : null;
            $eff = $w->cost_share !== null && $m1 !== null ? round($w->cost_share * $m1 / 100, 2) : null;
            if ($w->cost_share !== null) {
                $shareSum += $w->cost_share;
                $eff === null ? $complete = false : $effect += $eff;
            }
            $rows[] = ['key' => $w->commodity, 'name' => $l['name'], 'level' => $l['level'], 'urgency' => $engine->urgency($l['level'], $impact), 'impact' => $impact,
                'share' => $w->cost_share, 'alert_pct' => $w->alert_pct, 'alert_dir' => $w->alert_dir, 'm1' => $m1, 'effect' => $eff, 'price' => $p, 'headline' => $l['headline']];
        }

        return ['rows' => $rows, 'share_sum' => round($shareSum, 2), 'effect_sum' => $shareSum > 0 ? round($effect, 2) : null, 'effect_complete' => $complete];
    }

    /** @param array<string,float> $usd Monat => Preis */
    /**
     * Ereignisse & Wetter eines Rohstoffs: auffällige Seewege der Gruppe und – bei klimaempfindlichen Rohstoffen – die aktuelle El-Niño-/La-Niña-Phase.
     * Ohne relevante, abrufbare Quelle: Datenlücke (nie „alles ruhig“).
     *
     * @param  array{enso:?array,chokepoints:list<array>}  $climate
     */
    public function events(string $key, string $group, array $climate): array
    {
        $cfg = config('commodityradar_methodik.events');
        $relevant = $cfg['chokepoints'][$group] ?? [];
        $enso = $climate['enso'] ?? null;
        $phase = $enso['phase'] ?? 'neutral';
        $sensitive = $phase !== 'neutral' && in_array($key, $cfg['enso_sensitive'][$phase] ?? [], true);
        $anySensitive = collect($cfg['enso_sensitive'])->flatten()->contains($key);
        $haveCp = $climate['chokepoints'] !== [];
        if ($relevant === [] && ! $anySensitive) {
            return ['gap' => 'Für diesen Rohstoff sind keine relevanten Seewege oder Klimafaktoren hinterlegt'];
        }
        $usableCp = $relevant !== [] && $haveCp;
        $usableEnso = $anySensitive && $enso !== null;
        if (! $usableCp && ! $usableEnso) {
            return ['gap' => 'Seewege- und Klimadaten nicht abrufbar'];
        }
        $flagged = $usableCp ? collect($climate['chokepoints'])->filter(fn ($c) => $c['flag'] && in_array($c['label'], $relevant, true))->pluck('label')->values()->all() : [];

        return ['chokepoints' => $flagged, 'enso' => $usableEnso && $phase !== 'neutral' ? ['phase' => $phase, 'level' => $enso['level'], 'sensitive' => $sensitive] : null];
    }

    public function input(array $usd, ?float $fxLoss): array
    {
        if (count($usd) < 2) {
            return ['months' => 0, 'm1_pct' => null, 'm3_pct' => null, 'sigma_all' => null, 'sigma_recent' => null, 'fx_loss_pct' => $fxLoss];
        }
        ksort($usd);
        $changes = [];
        $prev = null;
        foreach ($usd as $ym => $v) {
            if ($prev !== null && $prev[1] > 0 && $this->monthsBetween($prev[0], $ym) === 1) {
                $changes[$ym] = ($v / $prev[1] - 1) * 100;
            }
            $prev = [$ym, $v];
        }
        $last = array_key_last($usd);
        $ref3 = Carbon::createFromFormat('Y-m-d', $last.'-01')->subMonths(3)->format('Y-m');
        $recent = array_slice($changes, -(int) config('commodityradar_methodik.volatility.window_months'), null, true);

        return [
            'months' => count($changes),
            'm1_pct' => isset($changes[$last]) ? round($changes[$last], 2) : null,
            'm3_pct' => isset($usd[$ref3]) && $usd[$ref3] > 0 ? round(($usd[$last] / $usd[$ref3] - 1) * 100, 2) : null,
            'sigma_all' => count($changes) >= 12 ? round($this->stdev(array_values($changes)), 3) : null,
            'sigma_recent' => count($recent) >= 9 ? round($this->stdev(array_values($recent)), 3) : null,
            'fx_loss_pct' => $fxLoss,
        ];
    }

    /** Wertverlust der Währung gegenüber dem US-Dollar in 3 Monaten (in %, positiv = verloren); null, wenn Kurse fehlen. */
    private function fxLoss(string $currency): ?float
    {
        $fx = $this->board->fxPerEur();
        $usd = $fx['USD'] ?? [];
        if ($usd === []) {
            return null;
        }
        $perCur = match ($currency) {
            'EUR' => $usd,
            'USD' => null,
            default => collect($usd)->mapWithKeys(fn ($u, $ym) => isset($fx[$currency][$ym]) && $fx[$currency][$ym] > 0 ? [$ym => $u / $fx[$currency][$ym]] : [])->all(),
        };
        if ($perCur === null) {
            return 0.0;
        }
        ksort($perCur);
        $now = array_key_last($perCur);
        $then = Carbon::createFromFormat('Y-m-d', $now.'-01')->subMonths((int) config('commodityradar_methodik.currency.months'))->format('Y-m');
        if (! isset($perCur[$then]) || $perCur[$then] <= 0) {
            return null;
        }

        return round((1 - $perCur[$now] / $perCur[$then]) * 100, 2);
    }

    /** Gruppenlage = Durchschnitt der Punktanteile der bewerteten Rohstoffe der Gruppe; „Unklar“, wenn keiner bewertet ist. */
    private function groups(array $items): array
    {
        $cfg = config('commodityradar_methodik.levels');
        $out = [];
        foreach (config('commodities.groups') as $gk => $gname) {
            $in = collect($items)->where('group', $gk);
            $rated = $in->filter(fn ($r) => $r['level'] !== 'unclear');
            $ratio = $rated->isEmpty() ? null : $rated->avg('ratio');
            $level = 'unclear';
            if ($ratio !== null) {
                $level = 'stable';
                foreach (['watch', 'elevated', 'critical'] as $l) {
                    if ($ratio >= $cfg[$l]) {
                        $level = $l;
                    }
                }
            }
            $order = ['critical' => 3, 'elevated' => 2, 'watch' => 1];
            $out[$gk] = [
                'name' => $gname, 'level' => $level, 'ratio' => $ratio !== null ? round($ratio, 3) : null, 'total' => $in->count(), 'rated' => $rated->count(),
                'noteworthy' => $rated->filter(fn ($r) => isset($order[$r['level']]))->sortByDesc(fn ($r) => $order[$r['level']] * 100 + $r['ratio'] * 10)->pluck('name')->values()->all(),
            ];
        }

        return $out;
    }

    private function stdev(array $v): float
    {
        $n = count($v);
        $mean = array_sum($v) / $n;

        return sqrt(array_sum(array_map(fn ($x) => ($x - $mean) ** 2, $v)) / max(1, $n - 1));
    }

    private function monthsBetween(string $a, string $b): int
    {
        [$ya, $ma] = array_map('intval', explode('-', $a));
        [$yb, $mb] = array_map('intval', explode('-', $b));

        return ($yb - $ya) * 12 + $mb - $ma;
    }
}
