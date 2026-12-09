<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\LogisticsRadar\Models\LogisticsScore;
use Illuminate\Support\Carbon;

/**
 * Speichert die Lage je Markt und Verkehrsträger. Ein Verkehrsträger wird nur dann neu gespeichert,
 * wenn sich Stufe, Handlung oder Punkte geändert haben oder der letzte Eintrag älter als 20 Stunden ist – so bleibt „seit gestern“
 * möglich, ohne bei jedem Lauf Zeilen zu schreiben. Aufbewahrung: 14 Tage alle Einträge, danach je Tag der letzte, bis 400 Tage.
 */
class LogisticsScoreRunner
{
    private const REFRESH_HOURS = 20;

    private const ALL_DAYS = 14;

    private const DAILY_DAYS = 400;

    public function __construct(private LogisticsAssessment $assessment) {}

    /** @return int Anzahl neu gespeicherter Bewertungen */
    public function run(): int
    {
        $now = now()->startOfSecond();
        $n = 0;
        foreach (array_keys(config('markets.markets')) as $market) {
            $last = LogisticsScore::where('market', $market)->orderByDesc('calculated_at')->get()->unique('mode')->keyBy('mode');
            foreach ($this->assessment->forMarket($market)['modes'] as $key => $r) {
                $inputs = $r['input'];
                unset($r['input']);
                $prev = $last->get($key);
                $same = $prev && $prev->level === $r['level'] && $prev->urgency === $r['urgency'] && (int) $prev->score === (int) $r['score'] && (int) $prev->max === (int) $r['max'];
                if ($same && $prev->calculated_at->gt($now->copy()->subHours(self::REFRESH_HOURS))) {
                    continue;
                }
                LogisticsScore::create(['market' => $market, 'mode' => $key, 'calculated_at' => $now, 'methodology' => $r['methodology'],
                    'level' => $r['level'], 'urgency' => $r['urgency'], 'score' => $r['score'], 'max' => $r['max'], 'result' => $r, 'input' => $inputs]);
                $n++;
            }
        }
        $this->snapshotRoutes($now);
        $this->thin($now);

        return $n;
    }

    /** Lage jeder Strecke einmal je Tag festhalten (der letzte Lauf des Tages gilt) – Verlauf für „Meine Routen“. */
    private function snapshotRoutes(Carbon $now): void
    {
        $assessor = app(LogisticsRouteAssessor::class);
        $nodes = app(LogisticsNodes::class)->all();
        $lage = [];
        $day = $now->copy()->timezone('Europe/Vienna')->toDateString();
        foreach (\App\Modules\LogisticsRadar\Models\LogisticsRoute::with('user')->get() as $r) {
            if (! $r->user) {
                continue;
            }
            $market = $r->user->marketKeys()[0] ?? config('markets.default', 'AT');
            $lage[$market] ??= $this->assessment->forMarket($market);
            $res = $assessor->one($r, $lage[$market], $nodes);
            \App\Modules\LogisticsRadar\Models\LogisticsRouteLevel::updateOrCreate(['route_id' => $r->id, 'day' => $day], ['level' => $res['level'], 'urgency' => $res['urgency']]);
        }
        \App\Modules\LogisticsRadar\Models\LogisticsRouteLevel::where('day', '<', $now->copy()->subDays(self::DAILY_DAYS)->toDateString())->delete();
    }

    private function thin(Carbon $now): void
    {
        $rows = LogisticsScore::where('calculated_at', '<', $now->copy()->subDays(self::ALL_DAYS))->get(['id', 'market', 'mode', 'calculated_at']);
        $drop = $rows->groupBy(fn ($r) => $r->market.'|'.$r->mode.'|'.$r->calculated_at->copy()->timezone('Europe/Vienna')->toDateString())
            ->flatMap(fn ($day) => $day->sortBy('calculated_at')->slice(0, -1)->pluck('id'))->all();
        foreach (array_chunk($drop, 500) as $chunk) {
            LogisticsScore::whereIn('id', $chunk)->delete();
        }
        LogisticsScore::where('calculated_at', '<', $now->copy()->subDays(self::DAILY_DAYS))->delete();
    }
}
