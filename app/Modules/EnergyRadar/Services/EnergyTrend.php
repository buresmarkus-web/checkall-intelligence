<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Modules\FreshRadar\Risk\Labels;
use Illuminate\Support\Carbon;

/** Vergleich der aktuellen Lage mit der Berechnung von etwa gestern (mindestens 20 Stunden Abstand). */
class EnergyTrend
{
    /** @return array{latest:?Carbon,ref:?Carbon,changes:list<array{carrier:string,name:string,kind:string,text:string}>} */
    public function changes(string $market, array $names): array
    {
        $latest = EnergyScore::where('market', $market)->max('calculated_at');
        if ($latest === null) {
            return ['latest' => null, 'ref' => null, 'changes' => []];
        }
        $latest = Carbon::parse($latest);
        $ref = EnergyScore::where('market', $market)->where('calculated_at', '<=', $latest->copy()->subHours(20))->max('calculated_at');
        if ($ref === null) {
            return ['latest' => $latest, 'ref' => null, 'changes' => []];
        }
        $now = EnergyScore::where('market', $market)->where('calculated_at', $latest)->get()->keyBy('carrier');
        $before = EnergyScore::where('market', $market)->where('calculated_at', $ref)->get()->keyBy('carrier');
        $order = ['stable' => 0, 'watch' => 1, 'elevated' => 2, 'critical' => 3];
        $out = [];
        foreach ($now as $key => $n) {
            $b = $before->get($key);
            if (! $b || ($b->level === $n->level && $b->urgency === $n->urgency)) {
                continue;
            }
            $name = $names[$key] ?? $key;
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
            $out[] = ['carrier' => $key, 'name' => $name, 'kind' => $kind, 'text' => $text];
        }

        return ['latest' => $latest, 'ref' => Carbon::parse($ref), 'changes' => $out];
    }
}
