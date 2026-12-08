<?php

namespace App\Modules\EnergyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EnergyRadar: Strompreis Day-Ahead (Stundenwerte heute/morgen, Vergleichswerte) und aktueller Erzeugungsmix je Markt.
 * Quelle: Energy-Charts (Fraunhofer ISE; Daten u. a. Bundesnetzagentur | SMARD.de), CC BY 4.0.
 * Fehlt ein Wert, bleibt er null (= Datenlücke) – nie 0. Ein Markt darf ausfallen, wenn mindestens einer funktioniert.
 */
class EnergyChartsPowerCollector implements Collector
{
    /** Erzeugungsarten der Quelle → Gruppe im Radar. Alles andere (Last, Anteile, Handel, Pumpverbrauch) gehört nicht zur Erzeugung. */
    private const GROUPS = [
        'Hydro Run-of-River' => 'hydro', 'Hydro water reservoir' => 'hydro', 'Hydro pumped storage' => 'hydro',
        'Wind onshore' => 'wind', 'Wind offshore' => 'wind', 'Solar' => 'solar',
        'Fossil gas' => 'gas', 'Fossil brown coal / lignite' => 'coal', 'Fossil hard coal' => 'coal', 'Fossil coal-derived gas' => 'coal',
        'Fossil oil' => 'oil', 'Nuclear' => 'nuclear', 'Biomass' => 'biomass', 'Geothermal' => 'other', 'Waste' => 'other', 'Others' => 'other',
    ];

    public function collect(): array
    {
        $base = rtrim(config('freshradar.sources.energy_power.url'), '/');
        $rows = [];
        $errors = [];
        foreach (config('markets.markets') as $market => $profile) {
            try {
                array_push($rows, ...$this->market($market, $profile['power']['zone'] ?? $market, $base));
            } catch (\Throwable $e) {
                $errors[] = "$market: ".$e->getMessage();
            }
        }
        if ($rows === []) {
            throw new RuntimeException('Strom (Energy-Charts): '.implode('; ', $errors));
        }

        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function market(string $market, string $zone, string $base): array
    {
        $today = now('Europe/Vienna')->startOfDay();
        $series = $this->prices($base, $zone, $today->copy()->subDays(8)->utc()->toDateString(), $today->copy()->addDays(2)->utc()->toDateString());
        $hourly = $this->hourly($series);

        $dayAvg = fn (Carbon $from, Carbon $to) => $this->avg(array_filter($hourly, fn ($p, $t) => $t >= $from->getTimestamp() && $t < $to->getTimestamp(), ARRAY_FILTER_USE_BOTH));
        $todayAvg = $dayAvg($today, $today->copy()->addDay());
        if ($todayAvg === null) {
            throw new RuntimeException('keine Preise für heute');
        }

        // Vorjahr: 7-Tage-Schnitt der gleichen Woche (Fehler = Lücke, kein Abbruch).
        $yearAgo = null;
        try {
            $ya = $this->hourly($this->prices($base, $zone, $today->copy()->subYear()->subDays(7)->utc()->toDateString(), $today->copy()->subYear()->utc()->toDateString()));
            $yearAgo = $this->avg($ya);
        } catch (\Throwable) {
        }

        $points = [];
        foreach ($hourly as $t => $p) {
            if ($t >= $today->getTimestamp()) {
                $points[] = [$t, round($p, 2)];
            }
        }
        $rows = [[
            'market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'power_price', 'period' => $today->toDateString(),
            'value' => $todayAvg,
            'payload' => [
                'unit' => 'EUR/MWh', 'zone' => $zone, 'points' => $points,
                'yesterday_avg' => $dayAvg($today->copy()->subDay(), $today),
                'week_avg' => $dayAvg($today->copy()->subDays(7), $today),
                'year_ago_week_avg' => $yearAgo,
                'min' => $points ? min(array_column($points, 1)) : null, 'max' => $points ? max(array_column($points, 1)) : null,
                'tomorrow' => count(array_filter($points, fn ($p) => $p[0] >= $today->copy()->addDay()->getTimestamp())) > 0,
                'daily' => $this->daily($hourly, $today),
            ],
        ]];

        try {
            $mix = $this->mix($base, $market, $today);
            if ($mix) {
                $rows[] = $mix;
            }
        } catch (\Throwable) {
            // Mix fehlt → Datenlücke auf der Seite, Preis bleibt.
        }

        return $rows;
    }

    /** @return array{0:list<int>,1:list<?float>} */
    private function prices(string $base, string $zone, string $start, string $end): array
    {
        $r = Http::timeout(30)->retry(2, 1500, throw: false)->get("$base/price", ['bzn' => $zone, 'start' => $start, 'end' => $end]);
        if (! $r->successful()) {
            throw new RuntimeException("Preis HTTP {$r->status()}");
        }
        $ts = $r->json('unix_seconds');
        $price = $r->json('price');
        if (! is_array($ts) || ! is_array($price) || count($ts) !== count($price) || $ts === []) {
            throw new RuntimeException('unerwartetes Format (unix_seconds/price)');
        }

        return [$ts, $price];
    }

    /** Viertelstunden → Stundenmittel (Schlüssel = Stundenbeginn als Unix-Zeit). Lücken (null) werden übersprungen. */
    private function hourly(array $series): array
    {
        [$ts, $price] = $series;
        $buckets = [];
        foreach ($ts as $i => $t) {
            if ($price[$i] === null || ! is_numeric($price[$i])) {
                continue;
            }
            $buckets[intdiv((int) $t, 3600) * 3600][] = (float) $price[$i];
        }
        ksort($buckets);

        return array_map(fn ($v) => array_sum($v) / count($v), $buckets);
    }

    private function avg(array $values): ?float
    {
        return $values === [] ? null : round(array_sum($values) / count($values), 2);
    }

    /** Tagesmittel der letzten Tage (für den Mini-Verlauf), älteste zuerst. */
    private function daily(array $hourly, Carbon $today): array
    {
        $out = [];
        for ($d = 7; $d >= 0; $d--) {
            $from = $today->copy()->subDays($d);
            $v = $this->avg(array_filter($hourly, fn ($p, $t) => $t >= $from->getTimestamp() && $t < $from->copy()->addDay()->getTimestamp(), ARRAY_FILTER_USE_BOTH));
            if ($v !== null) {
                $out[] = $v;
            }
        }

        return $out;
    }

    private function mix(string $base, string $market, Carbon $today): ?array
    {
        $r = Http::timeout(30)->retry(2, 1500, throw: false)->get("$base/public_power", [
            'country' => strtolower($market), 'start' => $today->copy()->subDay()->utc()->toDateString(), 'end' => $today->copy()->addDay()->utc()->toDateString(),
        ]);
        if (! $r->successful()) {
            return null;
        }
        $ts = $r->json('unix_seconds');
        $types = collect($r->json('production_types') ?? [])->filter(fn ($t) => isset($t['name'], $t['data']) && is_array($t['data']))->keyBy('name');
        $load = $types->get('Load')['data'] ?? null;
        if (! is_array($ts) || $load === null) {
            return null;
        }
        $now = now()->getTimestamp();
        $i = null;
        for ($k = count($ts) - 1; $k >= 0; $k--) {
            if ($ts[$k] <= $now && $load[$k] !== null) {
                $i = $k;
                break;
            }
        }
        if ($i === null) {
            return null;
        }
        $groups = [];
        foreach (self::GROUPS as $name => $g) {
            $v = $types->get($name)['data'][$i] ?? null;
            if ($v !== null && is_numeric($v)) {
                $groups[$g] = ($groups[$g] ?? 0) + max(0.0, (float) $v);
            }
        }
        $share = $types->get('Renewable share of load')['data'][$i] ?? null;
        $trade = $types->get('Cross border electricity trading')['data'][$i] ?? null;

        return [
            'market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'power_mix', 'period' => $today->toDateString(),
            'value' => is_numeric($share) ? round((float) $share, 1) : null,
            'status' => is_numeric($share) ? 'ok' : 'gap', 'gap_reason' => is_numeric($share) ? null : 'Erneuerbaren-Anteil nicht gemeldet',
            'payload' => [
                'at' => (int) $ts[$i], 'load_mw' => round((float) $load[$i], 1),
                'residual_mw' => is_numeric($types->get('Residual load')['data'][$i] ?? null) ? round((float) $types->get('Residual load')['data'][$i], 1) : null,
                'groups_mw' => array_map(fn ($v) => round($v, 1), $groups),
                'net_import_mw' => is_numeric($trade) ? round((float) $trade, 1) : null,
            ],
        ];
    }
}
