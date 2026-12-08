<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\EnergyRadar\Models\EnergyScore;
use Illuminate\Support\Carbon;

/**
 * Speichert die Lage je Markt und Energieträger (Methodik aus config/energyradar_methodik.php), damit Verläufe und
 * „was ist neu seit gestern“ möglich sind. Aufbewahrung wie FreshRadar: 14 Tage alle Läufe, danach der letzte Lauf je Tag bis 400 Tage.
 */
class EnergyScoreRunner
{
    private const ALL_RUNS_DAYS = 14;

    private const DAILY_DAYS = 400;

    public function __construct(private EnergyAssessment $assessment) {}

    /** @return int Anzahl gespeicherter Bewertungen */
    public function run(): int
    {
        $now = now()->startOfSecond();
        $n = 0;
        foreach (array_keys(config('markets.markets')) as $market) {
            foreach ($this->assessment->forMarket($market)['carriers'] as $key => $r) {
                $inputs = $r['input'] ?? [];
                unset($r['input']);
                EnergyScore::create([
                    'market' => $market, 'carrier' => $key, 'calculated_at' => $now, 'methodology' => $r['methodology'],
                    'level' => $r['level'], 'urgency' => $r['urgency'], 'score' => $r['score'], 'max' => $r['max'],
                    'result' => $r, 'input' => $inputs,
                ]);
                $n++;
            }
        }
        $this->thin($now);

        return $n;
    }

    private function thin(Carbon $now): void
    {
        $times = EnergyScore::where('calculated_at', '<', $now->copy()->subDays(self::ALL_RUNS_DAYS))->distinct()->pluck('calculated_at')
            ->map(fn ($t) => Carbon::parse($t));
        $drop = $times->groupBy(fn ($t) => $t->copy()->timezone('Europe/Vienna')->toDateString())
            ->flatMap(fn ($day) => $day->sort()->slice(0, -1))->map(fn ($t) => $t->toDateTimeString())->values()->all();
        foreach (array_chunk($drop, 500) as $chunk) {
            EnergyScore::whereIn('calculated_at', $chunk)->delete();
        }
        EnergyScore::where('calculated_at', '<', $now->copy()->subDays(self::DAILY_DAYS))->delete();
    }
}
