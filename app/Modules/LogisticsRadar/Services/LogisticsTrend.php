<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\LogisticsRadar\Models\LogisticsScore;
use App\Modules\FreshRadar\Risk\Labels;
use Illuminate\Support\Carbon;

/** Vergleich der aktuellen Lage mit dem Stand von vor mindestens 20 Stunden (etwa gestern). */
class LogisticsTrend
{
    /** @return array{ref:?Carbon,changes:list<array{key:string,name:string,kind:string,text:string}>} */
    public function changes(string $market, array $names): array
    {
        $now = LogisticsScore::where('market', $market)->orderByDesc('calculated_at')->get()->unique('mode')->keyBy('mode');
        if ($now->isEmpty()) {
            return ['ref' => null, 'changes' => []];
        }
        $cut = now()->subHours(20);
        $before = LogisticsScore::where('market', $market)->where('calculated_at', '<=', $cut)->orderByDesc('calculated_at')->get()->unique('mode')->keyBy('mode');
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

    /** Lage-Wert (0–100, höher = angespannter) je Verkehrsträger und Tag, älteste zuerst; Tage ohne belastbare Bewertung („Unklar“) bleiben null. @return array<string,list<?float>> */
    public function modeSeries(string $market, int $days = 30): array
    {
        $from = now('Europe/Vienna')->startOfDay()->subDays($days - 1);
        $rows = LogisticsScore::where('market', $market)->where('calculated_at', '>=', $from->copy()->utc())->orderBy('calculated_at')->get(['mode', 'level', 'score', 'max', 'calculated_at']);
        $out = [];
        foreach (array_keys(config('logisticsradar_methodik.modes')) as $mode) {
            $byDay = [];
            foreach ($rows->where('mode', $mode) as $r) {
                $byDay[$r->calculated_at->copy()->timezone('Europe/Vienna')->toDateString()] = ($r->level === 'unclear' || ! $r->max) ? null : round($r->score / $r->max * 100, 1);
            }
            $out[$mode] = $this->days($from, $days, $byDay);
        }

        return $out;
    }

    /** Stufe je Strecke und Tag als Wert (Stabil 0, Beobachten 33, Erhöht 67, Kritisch 100; Unklar = Lücke). @return array<int,list<?float>> */
    public function routeSeries(array $routeIds, int $days = 30): array
    {
        $from = now('Europe/Vienna')->startOfDay()->subDays($days - 1);
        $val = ['stable' => 0, 'watch' => 33, 'elevated' => 67, 'critical' => 100];
        $rows = \App\Modules\LogisticsRadar\Models\LogisticsRouteLevel::whereIn('route_id', $routeIds)->where('day', '>=', $from->toDateString())->get();
        $out = [];
        foreach ($routeIds as $id) {
            $byDay = [];
            foreach ($rows->where('route_id', $id) as $r) {
                $byDay[substr((string) $r->day, 0, 10)] = $val[$r->level] ?? null;
            }
            $out[$id] = $this->days($from, $days, $byDay);
        }

        return $out;
    }

    /** @return list<?float> */
    private function days(Carbon $from, int $days, array $byDay): array
    {
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $out[] = $byDay[$from->copy()->addDays($i)->toDateString()] ?? null;
        }

        return $out;
    }
}
