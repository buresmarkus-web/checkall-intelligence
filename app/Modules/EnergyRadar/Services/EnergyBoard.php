<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Support\Carbon;

/**
 * Lesesicht des EnergyRadar (Schritt 1: Kennzahlen, noch keine Lagebewertung).
 * Jede Methode liefert ein Array oder null. null = Datenlücke (nie 0, nie Ersatzwert).
 * Veraltete Werte (über der erlaubten Frist) gelten ebenfalls als Datenlücke.
 */
class EnergyBoard
{
    public const GROUP_LABELS = [
        'hydro' => 'Wasserkraft', 'wind' => 'Wind', 'solar' => 'Photovoltaik', 'gas' => 'Erdgas', 'coal' => 'Kohle',
        'oil' => 'Öl', 'nuclear' => 'Atom', 'biomass' => 'Biomasse', 'other' => 'Sonstige (Geothermie, Abfall u. a.)',
    ];

    public const GROUP_COLORS = [
        'hydro' => '#0071E3', 'wind' => '#5AC8FA', 'solar' => '#FFB800', 'gas' => '#FF7A14', 'coal' => '#6E6E73',
        'oil' => '#8E6B3E', 'nuclear' => '#AF52DE', 'biomass' => '#34C759', 'other' => '#A6ACB8',
    ];

    /** Strompreis Day-Ahead eines Marktes: Kennzahlen, Vergleichswerte und Stundenverlauf heute/morgen. */
    public function power(string $market): ?array
    {
        $o = $this->latest('energy_power', 'power_price', $market, $market);
        if (! $o || $o->value === null) {
            return null;
        }
        $p = $o->payload;
        $pct = fn ($ref) => $ref !== null && $ref > 0 ? round(($o->value / $ref - 1) * 100, 1) : null;

        return [
            'value' => (float) $o->value, 'unit' => 'EUR/MWh', 'fetched' => $o->fetched_at,
            'day' => $pct($p['yesterday_avg'] ?? null), 'week' => $pct($p['week_avg'] ?? null),
            'year' => ($p['year_ago_week_avg'] ?? null) > 0 && ($p['week_avg'] ?? null) !== null ? round(($p['week_avg'] / $p['year_ago_week_avg'] - 1) * 100, 1) : null,
            'points' => $p['points'] ?? [], 'min' => $p['min'] ?? null, 'max' => $p['max'] ?? null, 'tomorrow' => (bool) ($p['tomorrow'] ?? false),
            'daily' => $p['daily'] ?? [], 'week_avg' => $p['week_avg'] ?? null,
        ];
    }

    /** Aktueller Erzeugungsmix: Anteile an der Erzeugung je Gruppe, Erneuerbaren-Anteil an der Last. */
    public function mix(string $market): ?array
    {
        $o = $this->latest('energy_power', 'power_mix', $market, $market, allowGap: true);
        if (! $o) {
            return null;
        }
        $p = $o->payload;
        $groups = (array) ($p['groups_mw'] ?? []);
        $total = array_sum($groups);
        if ($total <= 0) {
            return null;
        }
        $rows = [];
        foreach (self::GROUP_LABELS as $g => $label) {
            if (isset($groups[$g]) && $groups[$g] > 0) {
                $rows[] = ['key' => $g, 'label' => $label, 'mw' => $groups[$g], 'share' => round($groups[$g] / $total * 100, 1), 'color' => self::GROUP_COLORS[$g]];
            }
        }
        usort($rows, fn ($a, $b) => $b['mw'] <=> $a['mw']);

        return [
            'rows' => $rows, 'total_mw' => round($total, 0), 'groups' => $groups,
            'renewable' => $o->status === 'ok' ? (float) $o->value : null,
            'load_mw' => $p['load_mw'] ?? null, 'net_import_mw' => $p['net_import_mw'] ?? null,
            'at' => isset($p['at']) ? Carbon::createFromTimestamp($p['at']) : null, 'fetched' => $o->fetched_at,
        ];
    }

    /** Ausblick Wind und Sonne: Abdeckung des Verbrauchs in den nächsten Stunden und Vergleich mit den letzten 7 Tagen; null = Datenlücke. */
    public function outlook(string $market): ?array
    {
        $o = $this->latest('energy_forecast', 'renewable_outlook', $market, $market);
        if (! $o || $o->value === null) {
            return null;
        }
        $p = $o->payload;

        return [
            'coverage_pct' => (float) $o->value, 'ref_pct' => $p['ref_pct'] ?? null, 'lowest_pct' => $p['lowest_pct'] ?? null, 'hours' => (int) ($p['hours'] ?? 0),
            'from' => isset($p['from']) ? Carbon::createFromTimestamp($p['from']) : null, 'until' => isset($p['until']) ? Carbon::createFromTimestamp($p['until']) : null,
            'fetched' => $o->fetched_at,
        ];
    }

    /** Weltmarktpreis: brent | gas_eu | coal | uranium. */
    public function commodity(string $key): ?array
    {
        $o = Observation::where('source_key', 'fred_energy')->where('subject_key', $key)->where('status', 'ok')->whereNotNull('value')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('period')->first();
        if (! $o) {
            return null;
        }
        $points = (array) ($o->payload['points'] ?? []);
        $date = Carbon::parse(strlen($o->period) === 7 ? $o->period.'-01' : $o->period);
        if ($date->lt(now()->subDays((int) ($o->payload['stale_after_days'] ?? 100)))) {
            return null;
        }
        $monthly = strlen($points[0][0] ?? '') === 10 && ($points[1][0] ?? null) && abs(Carbon::parse($points[1][0])->diffInDays(Carbon::parse($points[0][0]))) > 20;

        return $this->shape((float) $o->value, (string) ($o->payload['unit'] ?? ''), $points, $date, $monthly ? 'Vormonat' : 'Vortag', $monthly ? 31 : 1, $o->fetched_at, $monthly ? 'monatlich' : 'täglich');
    }

    /** Dieselpreis (EU Oil Bulletin, wöchentlich) je Markt; Schweiz hat keine Quelle = Datenlücke. */
    public function diesel(string $market): ?array
    {
        $col = config("markets.markets.$market.diesel_column");
        if (! $col) {
            return null;
        }
        $rows = Observation::where('source_key', 'oil_bulletin')->where('market', $market)->where('metric', 'diesel_eur_per_1000l')->where('status', 'ok')->whereNotNull('value')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('period')->limit(60)->get()->reverse()->values();
        if ($rows->count() < 2) {
            return null;
        }
        $last = $rows->last();
        $date = Carbon::parse($last->period);
        if ($date->lt(now()->subDays(21))) {
            return null;
        }

        return $this->shape((float) $last->value, 'EUR/1.000 l', $rows->map(fn ($r) => [$r->period, (float) $r->value])->all(), $date, 'Vorwoche', 7, $last->fetched_at, 'wöchentlich');
    }

    /** Stand für die Verlaufs-/Vergleichsdarstellung: Veränderung zur Vorperiode und zum Vorjahr (nur, wenn ein Vergleichswert vorliegt). */
    private function shape(float $value, string $unit, array $points, Carbon $date, string $prevLabel, int $prevDays, $fetched, string $cadence): array
    {
        $at = function (int $days, int $tol) use ($points, $date) {
            $target = $date->copy()->subDays($days);
            $best = null;
            $bestDiff = $tol + 1;
            foreach ($points as [$d, $v]) {
                $diff = abs(Carbon::parse($d)->diffInDays($target, false));
                if ($diff < $bestDiff && Carbon::parse($d)->lt($date)) {
                    $best = $v;
                    $bestDiff = $diff;
                }
            }

            return $best;
        };
        $pct = fn ($ref) => $ref !== null && $ref > 0 ? round(($value / $ref - 1) * 100, 1) : null;

        return [
            'value' => $value, 'unit' => $unit, 'period' => $date, 'fetched' => $fetched, 'cadence' => $cadence,
            'stand' => $cadence === 'monatlich' ? 'Monat '.$date->format('m/Y') : 'Wert vom '.$date->format('d.m.Y'),
            'prev_label' => $prevLabel, 'prev' => $pct($at($prevDays, $prevDays <= 1 ? 4 : max(3, intdiv($prevDays, 5)))),
            'm30' => $pct($at(30, 5)), 'year' => $pct($at(365, 10)), 'series' => array_map(fn ($p) => (float) $p[1], array_slice($points, -40)),
        ];
    }

    private function latest(string $source, string $metric, string $market, string $subject, bool $allowGap = false): ?Observation
    {
        $maxAge = (int) config("freshradar.sources.$source.max_age_minutes", 360);
        $q = Observation::where('source_key', $source)->where('metric', $metric)->where('market', $market)->where('subject_key', $subject)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
            ->where('fetched_at', '>=', now()->subMinutes($maxAge));
        if (! $allowGap) {
            $q->where('status', 'ok');
        }

        return $q->orderByDesc('period')->first();
    }
}
