<?php

namespace App\Modules\FreshRadar\Risk;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;

class ScoreRunner
{
    /** Aufbewahrung der Einzelergebnisse in Tagen (danach gelöscht; Tagesverdichtung folgt mit dem Verlauf). */
    private const RETENTION_DAYS = 60;

    /** @return int Anzahl berechneter Sorten */
    public function run(): int
    {
        $cfg = config('freshradar_methodik');
        $inputs = (new InputBuilder($cfg))->build();
        $engine = new RiskEngine($cfg);
        $ids = Product::pluck('id', 'key');
        $now = now();
        $n = 0;

        foreach ($inputs as $key => $in) {
            $r = $engine->evaluate($in);
            Score::create([
                'product_id' => $ids[$key], 'calculated_at' => $now, 'methodology' => $r['methodology'],
                'level' => $r['level'], 'score' => $r['score'], 'coverage' => $r['coverage'],
                'impact' => $r['impact']['score'], 'urgency' => $r['urgency'], 'result' => $r, 'input' => $in,
            ]);
            $n++;
        }
        Score::where('calculated_at', '<', $now->copy()->subDays(self::RETENTION_DAYS))->delete();

        return $n;
    }
}
