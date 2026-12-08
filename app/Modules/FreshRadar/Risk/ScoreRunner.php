<?php

namespace App\Modules\FreshRadar\Risk;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Support\Market;

class ScoreRunner
{
    /** Aufbewahrung der Einzelergebnisse in Tagen (danach gelöscht; Tagesverdichtung folgt mit dem Verlauf). */
    /**
     * Nachvollziehbarkeit: Jede Berechnung bleibt vollständig (Ergebnis und alle Eingangswerte, komprimiert) gespeichert.
     * Die letzten ALL_RUNS_DAYS Tage mit jedem stündlichen Lauf, danach der letzte Lauf jedes Tages bis DAILY_DAYS Tage.
     */
    private const ALL_RUNS_DAYS = 14;

    private const DAILY_DAYS = 400;

    /** Berechnet alle Märkte. @return int Anzahl berechneter Sorten je Markt (des Standardmarktes) */
    public function run(): int
    {
        $now = now();
        $perMarket = [];
        foreach (Market::keys() as $market) {
            $perMarket[$market] = Market::with($market, fn () => $this->runMarket($market, $now));
        }
        $this->thin($now);

        return $perMarket[config('markets.default', 'AT')] ?? (int) max($perMarket);
    }

    /** Ältere Läufe ausdünnen: je Tag bleibt der letzte Lauf vollständig, die übrigen Stundenläufe entfallen; sehr alte Tage entfallen ganz. */
    private function thin($now): void
    {
        $cut = $now->copy()->subDays(self::ALL_RUNS_DAYS);
        $times = Score::withoutGlobalScopes()->where('calculated_at', '<', $cut)->distinct()->pluck('calculated_at')
            ->map(fn ($t) => \Illuminate\Support\Carbon::parse($t));
        $drop = $times->groupBy(fn ($t) => $t->copy()->timezone('Europe/Vienna')->toDateString())
            ->flatMap(fn ($day) => $day->sort()->slice(0, -1))
            ->map(fn ($t) => $t->toDateTimeString())->values()->all();
        foreach (array_chunk($drop, 500) as $chunk) {
            Score::withoutGlobalScopes()->whereIn('calculated_at', $chunk)->delete();
        }
        Score::withoutGlobalScopes()->where('calculated_at', '<', $now->copy()->subDays(self::DAILY_DAYS))->delete();
    }

    private function runMarket(string $market, $now): int
    {
        $cfg = config('freshradar_methodik');
        $inputs = (new InputBuilder($cfg, null, $market))->build();
        $engine = new RiskEngine($cfg);
        $ids = Product::pluck('id', 'key');
        $n = 0;

        foreach ($inputs as $key => $in) {
            $r = $engine->evaluate($in);
            Score::create([
                'product_id' => $ids[$key], 'market' => $market, 'calculated_at' => $now, 'methodology' => $r['methodology'],
                'level' => $r['level'], 'score' => $r['score'], 'coverage' => $r['coverage'],
                'impact' => $r['impact']['score'], 'urgency' => $r['urgency'], 'result' => $r, 'input' => $in,
            ]);
            $n++;
        }

        return $n;
    }
}
