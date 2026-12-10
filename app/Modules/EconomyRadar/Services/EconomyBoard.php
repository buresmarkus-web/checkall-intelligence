<?php

namespace App\Modules\EconomyRadar\Services;

use App\Modules\EconomyRadar\Risk\SeriesEngine;
use App\Modules\FreshRadar\Models\Observation;

/** Liest die Monatsreihen (Industriematerialien, Konjunktursignale) für einen Markt und bewertet sie mit der Methodik. Ohne frische Reihe: Datenlücke mit Grund. */
class EconomyBoard
{
    public function engine(): SeriesEngine
    {
        return new SeriesEngine(config('economyradar_methodik'));
    }

    /** @return array<string,Observation> neueste Beobachtung je Schlüssel */
    private function latest(string $source, string $type, string $market): array
    {
        $max = (int) config("freshradar.sources.$source.max_age_minutes", 86400);

        return Observation::where('source_key', $source)->where('subject_type', $type)->where('market', $market)->orderByDesc('fetched_at')->orderByDesc('id')->get()->unique('subject_key')
            ->filter(fn ($o) => $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)))->keyBy('subject_key')->all();
    }

    /** @return list<array<string,mixed>> Materialgruppen mit Lage (schlechteste zuerst, „Unklar“ ans Ende) */
    public function materials(string $market, string $impact = 'mid'): array
    {
        $obs = $this->latest('eurostat_ppi', 'material', $market);
        $out = [];
        foreach (config('materials.items') as $key => $it) {
            $o = $obs[$key] ?? null;
            $points = $o && $o->status === 'ok' ? (array) ($o->payload['points'] ?? []) : [];
            $res = $points ? $this->engine()->price($points, $impact) : ['level' => 'unclear', 'urgency' => 'data', 'headline' => 'Datenlücke: '.($o ? ($o->gap_reason ?: 'keine Reihe für dieses Land') : 'noch nicht abgerufen oder veraltet'), 'dimensions' => [], 'chance' => null,
                'last' => null, 'last_month' => null, 'pct1' => null, 'pct3' => null, 'pct12' => null, 'ratio' => null];
            $out[] = $res + ['key' => $key, 'name' => $it['name'], 'series' => array_map(fn ($p) => (float) $p[1], array_slice($points, -24)), 'fetched' => $o?->fetched_at];
        }
        $rank = ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4];
        usort($out, fn ($a, $b) => [$rank[$a['level']], -($a['ratio'] ?? 0)] <=> [$rank[$b['level']], -($b['ratio'] ?? 0)]);

        return $out;
    }

    /** @return list<array<string,mixed>> Konjunktursignale in der festen Reihenfolge der Konfiguration */
    public function economy(string $market): array
    {
        $obs = $this->latest('eurostat_economy', 'indicator', $market);
        $out = [];
        foreach (config('economy.indicators') as $key => $ind) {
            $o = $obs[$key] ?? null;
            $points = $o && $o->status === 'ok' ? (array) ($o->payload['points'] ?? []) : [];
            $res = $points ? $this->engine()->activity($points, $ind['kind']) : ['level' => 'unclear', 'urgency' => 'data', 'headline' => 'Datenlücke: '.($o ? ($o->gap_reason ?: 'keine Reihe für dieses Land') : 'noch nicht abgerufen oder veraltet'), 'chance' => null,
                'last' => null, 'last_month' => null, 'pct3' => null, 'abs3' => null];
            $out[] = $res + ['key' => $key, 'name' => $ind['name'], 'kind' => $ind['kind'], 'fetched' => $o?->fetched_at];
        }

        return $out;
    }
}
