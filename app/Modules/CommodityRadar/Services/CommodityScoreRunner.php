<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\CommodityRadar\Models\CommodityScore;
use Illuminate\Support\Carbon;

/**
 * Speichert die Lage je Markt und Rohstoff. Weil sich Monatswerte nur selten ändern, wird ein Rohstoff nur dann neu gespeichert,
 * wenn sich Stufe, Handlung oder Punkte geändert haben oder der letzte Eintrag älter als 20 Stunden ist – so bleibt „seit gestern“
 * möglich, ohne stündlich Hunderte Zeilen zu schreiben. Aufbewahrung: 14 Tage alle Einträge, danach je Tag der letzte, bis 400 Tage.
 */
class CommodityScoreRunner
{
    private const REFRESH_HOURS = 20;

    private const ALL_DAYS = 14;

    private const DAILY_DAYS = 400;

    public function __construct(private CommodityAssessment $assessment) {}

    /** @return int Anzahl neu gespeicherter Bewertungen */
    public function run(): int
    {
        $now = now()->startOfSecond();
        $n = 0;
        foreach (array_keys(config('markets.markets')) as $market) {
            $last = CommodityScore::where('market', $market)->orderByDesc('calculated_at')->get()->unique('commodity')->keyBy('commodity');
            foreach ($this->assessment->forMarket($market)['items'] as $key => $r) {
                $inputs = $r['input'];
                unset($r['input']);
                $prev = $last->get($key);
                $same = $prev && $prev->level === $r['level'] && $prev->urgency === $r['urgency'] && (int) $prev->score === (int) $r['score'] && (int) $prev->max === (int) $r['max'];
                if ($same && $prev->calculated_at->gt($now->copy()->subHours(self::REFRESH_HOURS))) {
                    continue;
                }
                CommodityScore::create(['market' => $market, 'commodity' => $key, 'calculated_at' => $now, 'methodology' => $r['methodology'],
                    'level' => $r['level'], 'urgency' => $r['urgency'], 'score' => $r['score'], 'max' => $r['max'], 'result' => $r, 'input' => $inputs]);
                $n++;
            }
        }
        $this->thin($now);

        return $n;
    }

    private function thin(Carbon $now): void
    {
        $rows = CommodityScore::where('calculated_at', '<', $now->copy()->subDays(self::ALL_DAYS))->get(['id', 'market', 'commodity', 'calculated_at']);
        $drop = $rows->groupBy(fn ($r) => $r->market.'|'.$r->commodity.'|'.$r->calculated_at->copy()->timezone('Europe/Vienna')->toDateString())
            ->flatMap(fn ($day) => $day->sortBy('calculated_at')->slice(0, -1)->pluck('id'))->all();
        foreach (array_chunk($drop, 500) as $chunk) {
            CommodityScore::whereIn('id', $chunk)->delete();
        }
        CommodityScore::where('calculated_at', '<', $now->copy()->subDays(self::DAILY_DAYS))->delete();
    }
}
