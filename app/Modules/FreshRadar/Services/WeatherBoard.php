<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Observation;

/** Wetter bei den aktuellen Herkunftsländern: amtliche Warnungen (MeteoAlarm), sonst Vorhersage (MET Norway, nicht amtlich). */
class WeatherBoard
{
    public const SEVERITY = [0 => ['Keine Warnung', 'stable'], 1 => ['Gelb', 'watch'], 2 => ['Orange', 'elevated'], 3 => ['Rot', 'critical']];

    public function __construct(private DecisionBoard $board)
    {
    }

    /** @return list<array<string,mixed>> */
    public function countries(): array
    {
        $by = [];
        foreach ($this->board->rows() as $x) {
            $reg = $x['r']['region'] ?? null;
            if (($reg['country'] ?? null) === null) {
                continue;
            }
            $by[$reg['country']]['products'][] = $x['product'];
            $by[$reg['country']]['regions'][$reg['label']] = true;
        }
        $countries = Country::whereIn('iso2', array_keys($by))->get()->keyBy('iso2');
        $meteo = Observation::where('source_key', 'meteoalarm')->where('metric', 'warning_max_severity')->get()->keyBy('subject_key');
        $met = Observation::where('source_key', 'met_norway')->get()->keyBy('subject_key');
        $geo = Observation::where('source_key', 'geosphere')->where('status', 'ok')->get()->keyBy('subject_key');
        $fc = config('freshradar_methodik.weather.forecast');

        $out = [];
        foreach ($by as $iso => $d) {
            $c = $countries[$iso] ?? null;
            $row = ['iso' => $iso, 'name' => $c?->name_de ?? $iso, 'products' => collect($d['products'])->sortBy('name_de')->values()->all(), 'rank' => 0];

            if ($c?->meteoalarm_slug !== null) {
                $o = $meteo[$iso] ?? null;
                if ($o === null) {
                    $row += ['kind' => 'gap', 'text' => 'Noch kein Abruf der amtlichen Warnungen', 'source' => 'MeteoAlarm'];
                } elseif ($o->status === 'gap') {
                    $row += ['kind' => 'gap', 'text' => $o->gap_reason ?? 'Abruf fehlgeschlagen', 'source' => 'MeteoAlarm'];
                } else {
                    [$label, $level] = self::SEVERITY[(int) $o->value] ?? self::SEVERITY[0];
                    $row += [
                        'kind' => 'official', 'level' => $level, 'label' => $label, 'rank' => (int) $o->value,
                        'active' => (int) ($o->payload['active_count'] ?? 0), 'next48' => (int) ($o->payload['next_48h_count'] ?? 0),
                        'types' => $o->payload['types'] ?? [], 'areas' => array_slice($o->payload['areas'] ?? [], 0, 8), 'source' => 'MeteoAlarm (amtlich)', 'asof' => $o->fetched_at,
                    ];
                }
            } else {
                $regions = [];
                foreach (array_keys($d['regions']) as $label) {
                    $o = $met[$label] ?? null;
                    if ($o === null || $o->status === 'gap') {
                        $regions[] = ['label' => $label, 'gap' => $o->gap_reason ?? 'Vorhersage noch nicht abgerufen'];
                        continue;
                    }
                    $p = $o->payload;
                    $striking = $p['frost_days'] > 0 || $p['heat_days'] > 0 || $p['max_wind_ms'] >= min(array_keys($fc['wind_ms']));
                    $regions[] = ['label' => $label, 'frost' => (int) $p['frost_days'], 'heat' => (int) $p['heat_days'], 'wind_kmh' => (int) round($p['max_wind_ms'] * 3.6), 'tmin' => $p['tmin'], 'tmax' => $p['tmax'], 'striking' => $striking, 'asof' => $o->fetched_at];
                }
                $anyStriking = collect($regions)->contains(fn ($r) => ! empty($r['striking']));
                $allGap = collect($regions)->every(fn ($r) => isset($r['gap']));
                $row += $allGap
                    ? ['kind' => 'gap', 'text' => 'Land nicht bei MeteoAlarm; Vorhersage nicht abrufbar', 'source' => 'MET Norway']
                    : ['kind' => 'forecast', 'regions' => $regions, 'level' => $anyStriking ? 'watch' : 'stable', 'label' => $anyStriking ? 'Auffällig (Vorhersage)' : 'Ruhig (Vorhersage)', 'rank' => $anyStriking ? 1 : 0, 'source' => 'MET Norway (Vorhersage, nicht amtlich)'];
            }

            if ($iso === 'AT') {
                $row['regional'] = collect(array_keys($d['regions']))->map(fn ($l) => $geo[$l] ?? null)->filter()->map(fn ($o) => [
                    'label' => $o->subject_key, 'count' => (int) $o->value, 'municipality' => $o->payload['municipality'] ?? $o->subject_key,
                    'texts' => collect($o->payload['warnings'] ?? [])->pluck('text')->filter()->take(2)->all(),
                ])->values()->all();
            }
            $out[] = $row;
        }
        usort($out, fn ($a, $b) => [$b['kind'] === 'gap' ? 0 : 1, $b['rank'], count($b['products'])] <=> [$a['kind'] === 'gap' ? 0 : 1, $a['rank'], count($a['products'])]);

        return $out;
    }
}
