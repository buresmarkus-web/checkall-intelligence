<?php

namespace App\Support;

use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Models\SourceStatus;

/** Kennzahlen je Radar für die Steuerzentrale im Admin (Dashboard und Bereichs-Übersichten). Nur Lesen, keine Berechnung. */
class RadarStats
{
    /** @return array{total:int,current:int,problem:int,never:int,rows:list<array{key:string,name:string,health:string,last_ok:?\Illuminate\Support\Carbon,shared:list<string>}>} */
    public static function sources(string $radar): array
    {
        $status = SourceStatus::all()->keyBy('key');
        $rows = [];
        foreach (Radars::sourcesOf($radar) as $key) {
            $s = $status->get($key) ?? new SourceStatus(['key' => $key]);
            $rows[] = ['key' => $key, 'name' => config("freshradar.sources.$key.name", $key), 'health' => $s->health(), 'last_ok' => $s->last_ok_at,
                'shared' => array_values(array_diff(Radars::ofSource($key), [$radar]))];
        }
        $h = collect($rows)->pluck('health');

        return ['total' => count($rows), 'current' => $h->filter(fn ($x) => in_array($x, ['current', 'managed'], true))->count(),
            'problem' => $h->filter(fn ($x) => in_array($x, ['error', 'stale', 'not_connected'], true))->count(), 'never' => $h->filter(fn ($x) => $x === 'never')->count(), 'rows' => $rows];
    }

    /** @return ?array{on:bool,spent:float,budget:float} null, wenn der Bereich keine KI hat */
    public static function ki(string $radar): ?array
    {
        $cfg = config("freshradar_ki.radars.$radar");
        if (! $cfg) {
            return null;
        }

        return ['on' => AiSwitch::enabled($radar), 'spent' => app(AiRunner::class)->spentToday($radar), 'budget' => (float) $cfg['budget_eur']];
    }

    /** Aktive Benutzer (ohne Administratoren), die das Radar freigeschaltet haben. */
    public static function users(string $radar): int
    {
        return User::where('active', true)->where('role', 'user')->get()->filter(fn ($u) => $u->canSeeRadar($radar))->count();
    }

    /** @return array<string,int> Stufe → Anzahl (neueste Berechnung, Startmarkt) */
    public static function levels(string $radar): array
    {
        $market = config('markets.default', 'AT');
        $rows = match ($radar) {
            'fresh' => ($t = Score::withoutGlobalScopes()->where('market', $market)->max('calculated_at'))
                ? Score::withoutGlobalScopes()->where('market', $market)->where('calculated_at', $t)->pluck('level') : collect(),
            'energy' => EnergyScore::where('market', $market)->orderByDesc('calculated_at')->get(['carrier', 'level'])->unique('carrier')->pluck('level'),
            'commodity' => CommodityScore::where('market', $market)->orderByDesc('calculated_at')->get(['commodity', 'level'])->unique('commodity')->pluck('level'),
            'logistics' => \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->orderByDesc('calculated_at')->get(['mode', 'level'])->unique('mode')->pluck('level'),
            default => collect(),
        };

        return $rows->countBy()->all();
    }

    /** @return array<string,int> Status → Anzahl bekannter Lücken des Bereichs */
    public static function gaps(string $radar): array
    {
        return collect(config('luecken.items'))->where('radar', $radar)->countBy('status')->all();
    }
}
