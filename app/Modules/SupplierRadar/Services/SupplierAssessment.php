<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Risk\SupplierEngine;

/** Bewertet Länder und die Lieferanten eines Kontos. */
class SupplierAssessment
{
    private array $cache = [];

    public function __construct(private SupplierBoard $board) {}

    public function engine(): SupplierEngine
    {
        return new SupplierEngine(config('supplierradar_methodik'));
    }

    /** Eingabe der Engine für ein Land. */
    public function input(string $iso): array
    {
        $p = $this->board->stability($iso);
        $t = $this->board->travel($iso);

        return ['gdacs' => $this->board->gdacs($iso), 'quake' => $this->board->quake($iso), 'meteoalarm' => $this->board->meteoalarm($iso), 'travel' => $t['value'] ?? null, 'pv' => $p ? ['value' => $p['value'], 'year' => $p['year']] : null, 'governance' => $this->board->governance($iso), 'sanctions' => $this->board->sanctions($iso)];
    }

    /** @return array<string,mixed> Lage des Landes (mit mittlerer Wichtigkeit, ohne Ersatz) */
    public function country(string $iso): array
    {
        if (! isset($this->cache[$iso])) {
            $in = $this->input($iso);   // einmal je Land lesen (nicht doppelt)
            $this->cache[$iso] = $this->engine()->assess($in) + ['iso' => $iso, 'name' => config("supplier.countries.$iso", $iso), 'input' => $in];
        }

        return $this->cache[$iso];
    }

    /**
     * Lage aller Länder der Stammdaten auf einmal (wenige Abfragen statt je Land): die „Weltlage“ der Länder-Seite. Schlechteste zuerst, „Unklar“ ans Ende.
     *
     * @return list<array<string,mixed>>
     */
    public function world(): array
    {
        $latest = function (string $source, string $metric) {
            $max = (int) config("freshradar.sources.$source.max_age_minutes", 1440);

            return \App\Modules\FreshRadar\Models\Observation::where('source_key', $source)->where('subject_type', 'country')->where('metric', $metric)->orderByDesc('fetched_at')->orderByDesc('id')->get()
                ->unique('subject_key')->filter(fn ($o) => $o->status === 'ok' && $o->value !== null && $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)))->keyBy('subject_key');
        };
        $travel = $latest('travel_warnings', 'travel_warning');
        $pv = $latest('governance_wgi', 'political_stability');
        $sanc = $latest('sanctions_eu', 'sanctions_regime');
        $rl = $latest('governance_wgi', 'rule_of_law');
        $cc = $latest('governance_wgi', 'corruption_control');
        $meteo = $latest('meteoalarm', 'warning_max_severity');
        $st = \App\Modules\FreshRadar\Models\SourceStatus::find('gdacs');
        $gdacsOk = $st && $st->last_ok_at && $st->last_ok_at->gt(now()->subMinutes((int) config('freshradar.sources.gdacs.max_age_minutes', 720)));
        $qs = \App\Modules\FreshRadar\Models\SourceStatus::find('usgs_quakes');
        $quakeOk = $qs && $qs->last_ok_at && $qs->last_ok_at->gt(now()->subMinutes((int) config('freshradar.sources.usgs_quakes.max_age_minutes', 360)));
        $quakes = $quakeOk ? \App\Modules\FreshRadar\Models\Observation::where('source_key', 'usgs_quakes')->where('metric', 'quake_max_mag')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('fetched_at')->get()->unique('subject_key')->keyBy('subject_key') : collect();
        $events = $gdacsOk ? \App\Modules\FreshRadar\Models\Observation::where('source_key', 'gdacs')->where('metric', 'gdacs_alert')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->get()->groupBy('subject_key') : collect();
        $rank = ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4];
        $out = [];
        foreach (config('supplier.countries') as $iso => $name) {
            $e = $events->get($iso, collect());
            $in = [
                'gdacs' => $gdacsOk ? ['level' => $e->isEmpty() ? 0 : ((int) $e->max('value') >= 2 ? 3 : 2), 'events' => $e->map(fn ($x) => (string) ($x->payload['name'] ?? ''))->filter()->unique()->values()->all()] : null,
                'quake' => $quakeOk ? ['mag' => $quakes->has($iso) ? (float) $quakes[$iso]->value : 0.0, 'place' => $quakes[$iso]->payload['place'] ?? null] : null,
                'meteoalarm' => $meteo->has($iso) ? (int) $meteo[$iso]->value : null,
                'travel' => $travel->has($iso) ? (int) $travel[$iso]->value : null,
                'pv' => $pv->has($iso) ? ['value' => (float) $pv[$iso]->value, 'year' => (int) ($pv[$iso]->payload['year'] ?? $pv[$iso]->period)] : null,
                'governance' => $rl->has($iso) && $cc->has($iso) ? ['rule_of_law' => (float) $rl[$iso]->value, 'corruption_control' => (float) $cc[$iso]->value, 'year' => (int) ($rl[$iso]->payload['year'] ?? $rl[$iso]->period)] : null,
                'sanctions' => $sanc->has($iso) ? ['regime' => $sanc[$iso]->value >= 1, 'entries' => (int) ($sanc[$iso]->payload['entries'] ?? 0)] : null,
            ];
            $out[] = $this->engine()->assess($in) + ['iso' => $iso, 'name' => $name];
        }
        usort($out, fn ($a, $b) => [$rank[$a['level']], -($a['ratio'] ?? 0), $a['name']] <=> [$rank[$b['level']], -($b['ratio'] ?? 0), $b['name']]);

        return $out;
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId): array
    {
        $out = [];
        foreach (Supplier::where('user_id', $userId)->orderBy('name')->get() as $s) {
            $res = $this->engine()->assess($this->country($s->country)['input'], $s->importance, $s->replacement, $s->share_pct, $s->stock_days);
            $out[] = $res + ['id' => $s->id, 'name' => $s->name, 'country' => $s->country, 'annual_spend' => $s->annual_spend, 'country_name' => config("supplier.countries.{$s->country}", $s->country), 'place' => $s->place, 'goods' => $s->goods, 'category' => $s->category, 'what' => SupplierCategories::what($s->category, $s->goods), 'importance_key' => $s->importance, 'replacement' => $s->replacement, 'share_pct' => $s->share_pct, 'stock_days' => $s->stock_days];
        }

        return $out;
    }
}
