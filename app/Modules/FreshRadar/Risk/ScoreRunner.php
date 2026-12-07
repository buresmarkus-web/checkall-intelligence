<?php

namespace App\Modules\FreshRadar\Risk;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Support\Market;

class ScoreRunner
{
    /** Aufbewahrung der Einzelergebnisse in Tagen (danach gelöscht; Tagesverdichtung folgt mit dem Verlauf). */
    private const RETENTION_DAYS = 60;

    /** So lange bleiben Ergebnis und Eingänge einer Berechnung vollständig gespeichert. */
    private const FULL_DETAIL_HOURS = 3;

    /** Berechnet alle Märkte. @return int Anzahl berechneter Sorten je Markt (des Standardmarktes) */
    public function run(): int
    {
        $now = now();
        $perMarket = [];
        foreach (Market::keys() as $market) {
            $perMarket[$market] = Market::with($market, fn () => $this->runMarket($market, $now));
        }
        Score::withoutGlobalScopes()->where('calculated_at', '<', $now->copy()->subDays(self::RETENTION_DAYS))->delete();
        // Speicherplatz: Ergebnis und Eingänge (je Zeile mehrere KB) brauchen nur die letzten Stunden; für den Verlauf genügen Stufe, Wert und Handlung.
        Score::withoutGlobalScopes()->where('calculated_at', '<', $now->copy()->subHours(self::FULL_DETAIL_HOURS))
            ->whereRaw('LENGTH(result) > 20')->update(['result' => '{}', 'input' => '{}']);

        return $perMarket[config('markets.default', 'AT')] ?? (int) max($perMarket);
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
