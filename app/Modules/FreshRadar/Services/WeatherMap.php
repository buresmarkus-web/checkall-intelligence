<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Region;

/** Wetterkarte: Regen bzw. Temperatur je Herkunftsregion für heute, die nächsten 7 und 14 Tage (Vorhersage, Anzeige, nicht im Score). */
class WeatherMap
{
    public const WHEN = ['aktuell' => 'Heute', '7' => '7 Tage', '14' => '14 Tage'];

    public const VALUE = ['regen' => 'Regen', 'temp' => 'Temperatur'];

    public const MAPS = ['europa' => ['europe', 'Europa'], 'welt' => ['world', 'Welt']];

    /** Obergrenzen der Stufen (mm bzw. °C) und Farben von schwach nach stark. */
    private const SCALE = [
        'regen' => ['aktuell' => [0.5, 2, 5, 10, 20], '7' => [2, 10, 25, 50, 90], '14' => [5, 20, 50, 90, 150]],
        'temp' => ['aktuell' => [0, 8, 16, 24, 32], '7' => [5, 15, 25, 32, 38], '14' => [5, 15, 25, 32, 38]],
    ];

    private const COLORS = [
        'regen' => ['#EAF1FB', '#BFD8F7', '#86B6F0', '#4A8BE3', '#2A5FC2', '#16357E'],
        'temp' => ['#3A6FD8', '#8DB6EA', '#C5DDB0', '#F5D76E', '#F0974A', '#D6453B'],
    ];

    public function __construct(private DecisionBoard $board)
    {
    }

    /** @return array<string,mixed> */
    public function build(string $map, string $when, string $value): array
    {
        [$file] = self::MAPS[$map];
        $proj = MapProjection::load($file);
        $obs = Observation::where('source_key', 'open_meteo')->where('metric', 'forecast14d')->get()->keyBy('subject_key');

        // aktive Herkunftsregionen mit Sorten (Hervorhebung)
        $active = [];
        foreach ($this->board->rows() as $x) {
            $label = $x['r']['region']['label'] ?? null;
            if ($label) {
                $active[$label][] = $x['product']->name_de;
            }
        }

        $bins = self::SCALE[$value][$when];
        $points = [];
        $seen = [];
        $relevant = $this->relevantRegionIds();
        foreach (Region::orderBy('label')->get() as $r) {
            if (! isset($relevant[$r->id]) || isset($seen[$r->label])) {
                continue;
            }
            $seen[$r->label] = true;
            $xy = $proj->point($r->lat, $r->lon);
            if ($xy === null) {
                continue;
            }
            $o = $obs[$r->label] ?? null;
            $v = $o && $o->status === 'ok' ? $this->value($o->payload, $when, $value) : null;
            $points[] = [
                'label' => $r->label, 'country' => $r->country_iso2, 'x' => $xy[0], 'y' => $xy[1], 'value' => $v,
                'color' => $v === null ? '#C7C7CC' : self::COLORS[$value][$this->bin($v, $bins)],
                'gap' => $v === null ? ($o?->gap_reason ?? 'noch nicht abgerufen') : null,
                'products' => $active[$r->label] ?? [], 'active' => isset($active[$r->label]),
            ];
        }
        usort($points, fn ($a, $b) => [$b['active'], $b['value'] ?? -1e9] <=> [$a['active'], $a['value'] ?? -1e9]);

        $last = Observation::where('source_key', 'open_meteo')->where('metric', 'forecast14d')->max('fetched_at');
        $plan = $obs->first()?->payload['plan'] ?? null;

        return [
            'proj' => $proj, 'points' => $points, 'legend' => $this->legend($value, $bins), 'unit' => $value === 'regen' ? 'mm' : '°C',
            'asof' => $last ? \Illuminate\Support\Carbon::parse($last)->timezone('Europe/Vienna') : null, 'plan' => $plan,
            'withData' => collect($points)->whereNotNull('value')->count(),
        ];
    }

    /** Regionen, die für den aktuellen Markt eine Rolle spielen: heimischer Anbau, Importherkunft und Ausweichregionen seiner Sorten. @return array<int,true> */
    private function relevantRegionIds(): array
    {
        $market = \App\Support\Market::current();
        $ids = [];
        foreach (\App\Modules\FreshRadar\Models\Product::with('alternatives')->where('active', true)->get() as $p) {
            foreach ([$market === config('markets.default', 'AT') ? $p->region_at_id : ($p->domestic[$market] ?? null), $p->region_import_id] as $id) {
                if ($id) {
                    $ids[$id] = true;
                }
            }
            foreach ($p->alternatives as $a) {
                $ids[$a->id] = true;
            }
        }

        return $ids;
    }

    /** Heute: Tageswert (Regen) bzw. aktuelle Temperatur; 7/14 Tage: Regensumme bzw. höchste Tagestemperatur. */
    public function value(array $p, string $when, string $value): ?float
    {
        if ($when === 'aktuell') {
            return $value === 'regen' ? ($p['precip'][0] ?? null) : ($p['current']['temp'] ?? null);
        }
        $n = (int) $when;
        $series = $value === 'regen' ? array_slice($p['precip'], 0, $n) : array_slice($p['tmax'], 0, $n);
        if (count($series) < $n) {
            return null;   // keine Teilreihen
        }

        return round($value === 'regen' ? array_sum($series) : max($series), 1);
    }

    private function bin(float $v, array $bins): int
    {
        foreach ($bins as $i => $limit) {
            if ($v < $limit) {
                return $i;
            }
        }

        return count($bins);
    }

    /** @return list<array{color:string,label:string}> */
    private function legend(string $value, array $bins): array
    {
        $u = $value === 'regen' ? ' mm' : ' °C';
        $out = [['color' => self::COLORS[$value][0], 'label' => '< '.$bins[0].$u]];
        for ($i = 1; $i < count($bins); $i++) {
            $out[] = ['color' => self::COLORS[$value][$i], 'label' => $bins[$i - 1].'–'.$bins[$i].$u];
        }
        $out[] = ['color' => self::COLORS[$value][count($bins)], 'label' => '≥ '.end($bins).$u];

        return $out;
    }
}
