<?php

namespace App\Modules\EnergyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EnergyRadar: Ausblick Wind und Sonne. Prognose (Day-Ahead) für Wind, Photovoltaik und Last der nächsten Stunden je Markt,
 * verglichen mit dem, was Wind und Sonne in den letzten 7 Tagen zur gleichen Tageszeit tatsächlich abgedeckt haben.
 * Quelle: Energy-Charts (Fraunhofer ISE), CC BY 4.0. Fehlt eine der drei Prognosen, gibt es für den Markt keinen Wert (Datenlücke) – es wird nichts ergänzt.
 */
class EnergyChartsForecastCollector implements Collector
{
    /** Windarten je Markt, die vorliegen müssen (Deutschland hat zusätzlich Offshore-Wind). */
    private const WIND = ['AT' => ['wind_onshore'], 'DE' => ['wind_onshore', 'wind_offshore'], 'CH' => ['wind_onshore']];

    public function collect(): array
    {
        $base = rtrim(config('freshradar.sources.energy_forecast.url'), '/');
        $rows = [];
        $errors = [];
        foreach (array_keys(config('markets.markets')) as $market) {
            try {
                $rows[] = $this->market($market, $base);
            } catch (\Throwable $e) {
                $errors[] = "$market: ".$e->getMessage();
                $rows[] = ['market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'renewable_outlook', 'period' => 'aktuell',
                    'value' => null, 'status' => 'gap', 'gap_reason' => mb_substr($e->getMessage(), 0, 200)];
            }
        }
        if (count($errors) === count($rows)) {
            throw new RuntimeException('Ausblick Wind/Sonne: '.implode('; ', $errors));
        }

        return $rows;
    }

    private function market(string $market, string $base): array
    {
        $c = strtolower($market);
        $start = now('UTC')->toDateString();
        $end = now('UTC')->addDays(3)->toDateString();
        $wind = [];
        foreach (self::WIND[$market] ?? ['wind_onshore'] as $type) {
            $wind[] = $this->forecast($base, $c, $type, $start, $end);
        }
        $solar = $this->forecast($base, $c, 'solar', $start, $end);
        $load = $this->forecast($base, $c, 'load', $start, $end);

        $now = intdiv(now()->getTimestamp(), 3600) * 3600 + 3600;   // ab der nächsten vollen Stunde
        $hours = [];
        for ($t = $now; $t < $now + 48 * 3600; $t += 3600) {
            $w = 0.0;
            foreach ($wind as $series) {
                if (! isset($series[$t])) {
                    break 2;   // Prognose endet: Zeitraum endet hier, nichts wird fortgeschrieben
                }
                $w += $series[$t];
            }
            if (! isset($solar[$t], $load[$t]) || $load[$t] <= 0) {
                break;
            }
            $hours[$t] = ['vre' => $w + $solar[$t], 'load' => $load[$t]];
        }
        if ($hours === []) {
            throw new RuntimeException('Prognose für die nächsten Stunden liegt nicht vor');
        }

        $sumLoad = array_sum(array_column($hours, 'load'));
        $coverage = array_sum(array_column($hours, 'vre')) / $sumLoad * 100;
        // Niedrigste Abdeckung in einem 6-Stunden-Fenster (Dunkelflaute-Kriterium); bei kürzerem Zeitraum der ganze Zeitraum.
        $vals = array_values($hours);
        $win = min(6, count($vals));
        $lowest = null;
        for ($i = 0; $i + $win <= count($vals); $i++) {
            $slice = array_slice($vals, $i, $win);
            $p = array_sum(array_column($slice, 'vre')) / array_sum(array_column($slice, 'load')) * 100;
            $lowest = $lowest === null ? $p : min($lowest, $p);
        }

        $ref = $this->reference($base, $c, $market, array_map(fn ($t) => (int) gmdate('G', $t), array_keys($hours)));

        return [
            'market' => $market, 'subject_type' => 'market', 'subject_key' => $market, 'metric' => 'renewable_outlook', 'period' => now('Europe/Vienna')->toDateString(),
            'value' => round($coverage, 1),
            'payload' => ['hours' => count($hours), 'from' => array_key_first($hours), 'until' => array_key_last($hours) + 3600,
                'lowest_pct' => $lowest === null ? null : round($lowest, 1), 'ref_pct' => $ref === null ? null : round($ref, 1)],
        ];
    }

    /** Stundenmittel der Day-Ahead-Prognose in MW, Schlüssel = Stundenbeginn (Unix). */
    private function forecast(string $base, string $country, string $type, string $start, string $end): array
    {
        $r = Http::timeout(30)->retry(2, 1500, throw: false)->get("$base/public_power_forecast", [
            'country' => $country, 'production_type' => $type, 'forecast_type' => 'day-ahead', 'start' => $start, 'end' => $end,
        ]);
        $ts = $r->json('unix_seconds');
        $v = $r->json('forecast_values');
        if (! $r->successful() || ! is_array($ts) || ! is_array($v) || count($ts) !== count($v)) {
            throw new RuntimeException("Prognose $type nicht verfügbar");
        }

        return $this->hourly($ts, $v);
    }

    /**
     * Tatsächliche Abdeckung (Wind + Sonne ÷ Last) der letzten 7 Tage, nur für die Tageszeiten (UTC-Stunden) des Prognosezeitraums.
     * Weniger als 24 vergleichbare Stunden = kein Vergleichswert (null).
     */
    private function reference(string $base, string $country, string $market, array $hourOfDay): ?float
    {
        try {
            $r = Http::timeout(40)->retry(2, 1500, throw: false)->get("$base/public_power", [
                'country' => $country, 'start' => now('UTC')->subDays(8)->toDateString(), 'end' => now('UTC')->toDateString(),
            ]);
            $ts = $r->json('unix_seconds');
            $types = collect($r->json('production_types') ?? [])->keyBy('name');
            if (! $r->successful() || ! is_array($ts) || $types->get('Load') === null) {
                return null;
            }
            $get = fn (string $n) => is_array($types->get($n)['data'] ?? null) ? $this->hourly($ts, $types->get($n)['data']) : [];
            $series = [$get('Load'), $get('Solar'), $get('Wind onshore')];
            $offshore = $get('Wind offshore');
            $load = $series[0];
            $now = now()->getTimestamp() - 3600;
            $vre = $sumLoad = 0.0;
            $n = 0;
            foreach ($load as $t => $l) {
                if ($t > $now || $t < $now - 7 * 86400 || ! in_array((int) gmdate('G', $t), $hourOfDay, true) || ! isset($series[1][$t], $series[2][$t]) || $l <= 0) {
                    continue;
                }
                $vre += $series[1][$t] + $series[2][$t] + ($offshore[$t] ?? 0.0);
                $sumLoad += $l;
                $n++;
            }

            return $n >= 24 && $sumLoad > 0 ? $vre / $sumLoad * 100 : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function hourly(array $ts, array $values): array
    {
        $b = [];
        foreach ($ts as $i => $t) {
            if (isset($values[$i]) && is_numeric($values[$i])) {
                $b[intdiv((int) $t, 3600) * 3600][] = (float) $values[$i];
            }
        }

        return array_map(fn ($v) => array_sum($v) / count($v), $b);
    }
}
