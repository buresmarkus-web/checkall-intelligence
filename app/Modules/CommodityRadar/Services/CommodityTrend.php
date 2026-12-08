<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\FreshRadar\Risk\Labels;
use Illuminate\Support\Carbon;

/** Vergleich der aktuellen Lage mit dem Stand von vor mindestens 20 Stunden (etwa gestern). */
class CommodityTrend
{
    /** @return array{ref:?Carbon,changes:list<array{key:string,name:string,kind:string,text:string}>} */
    public function changes(string $market, array $names): array
    {
        $now = CommodityScore::where('market', $market)->orderByDesc('calculated_at')->get()->unique('commodity')->keyBy('commodity');
        if ($now->isEmpty()) {
            return ['ref' => null, 'changes' => []];
        }
        $cut = now()->subHours(20);
        $before = CommodityScore::where('market', $market)->where('calculated_at', '<=', $cut)->orderByDesc('calculated_at')->get()->unique('commodity')->keyBy('commodity');
        if ($before->isEmpty()) {
            return ['ref' => null, 'changes' => []];
        }
        $order = ['stable' => 0, 'watch' => 1, 'elevated' => 2, 'critical' => 3];
        $out = [];
        foreach ($now as $key => $n) {
            $b = $before->get($key);
            if (! $b || ($b->level === $n->level && $b->urgency === $n->urgency)) {
                continue;
            }
            if ($b->level === 'unclear' || $n->level === 'unclear') {
                $kind = 'data';
                $text = 'Datenlage geändert: '.Labels::LEVEL[$b->level].' → '.Labels::LEVEL[$n->level];
            } elseif ($b->level !== $n->level) {
                $kind = $order[$n->level] > $order[$b->level] ? 'worse' : 'better';
                $text = Labels::LEVEL[$b->level].' → '.Labels::LEVEL[$n->level];
            } else {
                $kind = 'urgency';
                $text = 'Handlung: '.Labels::URGENCY[$b->urgency].' → '.Labels::URGENCY[$n->urgency];
            }
            $out[] = ['key' => $key, 'name' => $names[$key] ?? $key, 'kind' => $kind, 'text' => $text];
        }

        return ['ref' => Carbon::parse($before->max('calculated_at')), 'changes' => $out];
    }
}
