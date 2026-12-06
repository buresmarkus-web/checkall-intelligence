<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Score;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Verlauf und Änderungen: Vergleich der letzten Berechnung mit der von etwa gestern sowie Tagesverlauf der letzten 7 Tage.
 * Ohne Vergleichsstand gibt es keinen Trend (nie ein erfundener „unverändert“-Wert).
 */
class TrendService
{
    /** Stufen in Reihenfolge der Schwere; „unklar“ ist nicht vergleichbar. */
    public const RANK = ['stable' => 0, 'watch' => 1, 'elevated' => 2, 'critical' => 3];

    /** Mindeständerung des Lage-Werts (Punkte), ab der ein Pfeil gezeigt wird. */
    public const MIN_DELTA = 5;

    private ?array $cache = null;

    /** @return array{latest:?CarbonInterface,ref:?CarbonInterface,now:array<int,array>,before:array<int,array>} */
    public function snapshots(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $latest = Score::max('calculated_at');
        if ($latest === null) {
            return $this->cache = ['latest' => null, 'ref' => null, 'now' => [], 'before' => []];
        }
        $latest = Carbon::parse($latest);
        // Vergleichsstand: jüngste Berechnung, die mindestens 20 Stunden zurückliegt (Ziel: etwa gestern).
        $ref = Score::where('calculated_at', '<=', $latest->copy()->subHours(20))->max('calculated_at');
        $pick = fn ($at) => Score::where('calculated_at', $at)->get(['product_id', 'level', 'score', 'urgency'])->keyBy('product_id')
            ->map(fn ($s) => ['level' => $s->level, 'score' => $s->score, 'urgency' => $s->urgency])->all();

        return $this->cache = [
            'latest' => $latest, 'ref' => $ref ? Carbon::parse($ref) : null,
            'now' => $pick($latest), 'before' => $ref ? $pick($ref) : [],
        ];
    }

    /** @return array{dir:string,delta:?float,label:string} dir: up (schlechter) | down (besser) | flat | none */
    public function trend(int $productId): array
    {
        $s = $this->snapshots();
        $a = $s['now'][$productId] ?? null;
        $b = $s['before'][$productId] ?? null;
        if ($a === null || $b === null || $a['score'] === null || $b['score'] === null) {
            return ['dir' => 'none', 'delta' => null, 'label' => 'kein Vergleich'];
        }
        $d = round($a['score'] - $b['score']);
        if ($d >= self::MIN_DELTA) {
            return ['dir' => 'up', 'delta' => $d, 'label' => "Lage-Wert +$d seit gestern"];
        }
        if ($d <= -self::MIN_DELTA) {
            return ['dir' => 'down', 'delta' => $d, 'label' => "Lage-Wert $d seit gestern"];
        }

        return ['dir' => 'flat', 'delta' => $d, 'label' => 'unverändert seit gestern'];
    }

    /**
     * Sorten, deren Stufe oder Handlung sich geändert hat. Wechsel von/zu „Unklar“ sind Datenlage-Änderungen, keine Verschlechterung.
     *
     * @return list<array{product_id:int,kind:string,from:string,to:string,urgency_from:?string,urgency_to:?string}>
     */
    public function changes(): array
    {
        $s = $this->snapshots();
        $out = [];
        foreach ($s['now'] as $id => $a) {
            $b = $s['before'][$id] ?? null;
            if ($b === null) {
                continue;
            }
            $kind = null;
            if ($a['level'] !== $b['level']) {
                $ra = self::RANK[$a['level']] ?? null;
                $rb = self::RANK[$b['level']] ?? null;
                $kind = ($ra === null || $rb === null) ? 'data' : ($ra > $rb ? 'worse' : 'better');
            } elseif ($a['urgency'] !== $b['urgency']) {
                $kind = 'urgency';
            }
            if ($kind) {
                $out[] = ['product_id' => $id, 'kind' => $kind, 'from' => $b['level'], 'to' => $a['level'], 'urgency_from' => $b['urgency'], 'urgency_to' => $a['urgency']];
            }
        }
        $order = ['worse' => 0, 'urgency' => 1, 'data' => 2, 'better' => 3];
        usort($out, fn ($x, $y) => $order[$x['kind']] <=> $order[$y['kind']]);

        return $out;
    }

    /**
     * Letzter Lage-Wert je Tag (Wien) der letzten $days Tage; fehlende Tage fehlen (keine Auffüllung).
     *
     * @return array<int,list<?float>> product_id => Werte (alt → neu); null = Tag ohne belegten Wert
     */
    public function series(int $days = 7): array
    {
        $from = now('Europe/Vienna')->startOfDay()->subDays($days - 1)->utc();
        $times = Score::where('calculated_at', '>=', $from)->distinct()->orderBy('calculated_at')->pluck('calculated_at')
            ->map(fn ($t) => Carbon::parse($t));
        // letzte Berechnung je Kalendertag
        $perDay = $times->groupBy(fn ($t) => $t->copy()->timezone('Europe/Vienna')->format('Y-m-d'))->map(fn ($g) => $g->last());
        $out = [];
        foreach ($perDay as $at) {
            foreach (Score::where('calculated_at', $at)->get(['product_id', 'score']) as $s) {
                $out[$s->product_id][] = $s->score;
            }
        }

        return $out;
    }
}
