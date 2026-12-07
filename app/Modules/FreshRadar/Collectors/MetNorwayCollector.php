<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Region;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * MET Norway Locationforecast (weltweit, kostenlos, Lizenz NLOD 2.0 / CC BY 4.0 mit Quellenangabe).
 * Ersatz für Herkunftsländer ohne amtliche Wetterwarnungen (MeteoAlarm): Vorhersage der nächsten 7 Tage je Region.
 * Gespeichert: Frosttage (Tmin < 0 °C), Hitzetage (Tmax ≥ 35 °C), stärkster mittlerer Wind (m/s), Tmin, Tmax.
 * Es ist eine Vorhersage, keine amtliche Warnung und keine Messung – so wird sie in der Oberfläche gekennzeichnet.
 * Pflicht der Nutzungsbedingungen: erkennbarer User-Agent, höchstens 20 Anfragen/s, nicht unnötig oft abrufen.
 */
class MetNorwayCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.met_norway');
        // Alle Herkunftsregionen: Ersatz für Länder ohne amtliche Warnquelle UND Rückfall, wenn die amtlichen Warnungen nicht aktuell sind.
        $regions = Region::orderBy('id')->get()->unique('label')->values();
        if ($regions->isEmpty()) {
            throw new RuntimeException('MET Norway: keine Regionen vorhanden (Stammdaten nicht importiert?)');
        }

        $rows = [];
        $ok = 0;
        foreach ($regions->chunk(8) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $cfg) {
                foreach ($chunk as $r) {
                    $pool->as((string) $r->id)->withUserAgent($cfg['user_agent'])->timeout(40)
                        ->get($cfg['url'], ['lat' => round($r->lat, 4), 'lon' => round($r->lon, 4)]);
                }
            });
            foreach ($chunk as $r) {
                $base = ['subject_type' => 'region', 'subject_key' => $r->label, 'metric' => 'forecast_max_wind_ms', 'period' => 'next7d'];
                try {
                    $res = $responses[(string) $r->id] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $s = $this->summarize($res->json(), $cfg['days']);
                    if ($s === null) {
                        throw new RuntimeException('Vorhersage unvollständig');
                    }
                    $rows[] = $base + ['value' => $s['max_wind_ms'], 'payload' => $s + ['country' => $r->country_iso2]];
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('MET Norway: keine Region abrufbar');
        }

        return $rows;
    }

    /** @return array{frost_days:int,heat_days:int,max_wind_ms:float,tmin:float,tmax:float,days:int,issued:?string}|null */
    public function summarize(mixed $json, int $days = 7): ?array
    {
        $series = $json['properties']['timeseries'] ?? null;
        if (! is_array($series) || $series === []) {
            return null;
        }
        $limit = Carbon::parse($series[0]['time'])->addDays($days);
        $perDay = [];
        $maxWind = 0.0;
        foreach ($series as $p) {
            $t = Carbon::parse($p['time']);
            if ($t->gte($limit)) {
                break;
            }
            $d = $p['data']['instant']['details'] ?? [];
            if (! isset($d['air_temperature'])) {
                continue;
            }
            $day = $t->format('Y-m-d');
            $perDay[$day]['min'] = min($perDay[$day]['min'] ?? INF, $d['air_temperature']);
            $perDay[$day]['max'] = max($perDay[$day]['max'] ?? -INF, $d['air_temperature']);
            $maxWind = max($maxWind, (float) ($d['wind_speed'] ?? 0));
        }
        if (count($perDay) < 3) {
            return null;
        }
        $heat = (float) config('freshradar.sources.met_norway.heat_c');

        return [
            'frost_days' => count(array_filter($perDay, fn ($x) => $x['min'] < 0)),
            'heat_days' => count(array_filter($perDay, fn ($x) => $x['max'] >= $heat)),
            'max_wind_ms' => round($maxWind, 1),
            'tmin' => round(min(array_column($perDay, 'min')), 1),
            'tmax' => round(max(array_column($perDay, 'max')), 1),
            'days' => count($perDay),
            'issued' => $json['properties']['meta']['updated_at'] ?? null,
        ];
    }
}
