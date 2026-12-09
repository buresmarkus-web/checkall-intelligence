<?php

namespace App\Modules\LogisticsRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * NOAA Aviation Weather Center: aktuelle Flughafenwetter-Meldung (METAR) je Frachtdrehkreuz – Sichtflugkategorie, Sicht, Wind, Böen, Wetter.
 * Gemessene Meldungen der Flughäfen, keine Vorhersage. Ohne aktuelle Meldung (älter als 2 Stunden) steht eine Datenlücke mit Grund, nie ein Ersatzwert.
 */
class AirportWeatherCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.aviationweather');
        $airports = config('logistics.airports');
        $r = Http::timeout(30)->retry(2, 2000, throw: false)->get($cfg['url'], ['ids' => implode(',', array_keys($airports)), 'format' => 'json']);
        if (! $r->successful() || ! is_array($r->json())) {
            throw new RuntimeException('Flughafenwetter: HTTP '.$r->status());
        }
        $byId = collect($r->json())->keyBy('icaoId');
        $rows = [];
        $ok = 0;
        foreach ($airports as $icao => [$name, $lat, $lon]) {
            $base = ['subject_type' => 'airport', 'subject_key' => $icao, 'metric' => 'flight_category'];
            $m = $byId->get($icao);
            $obs = $m && isset($m['obsTime']) ? Carbon::createFromTimestampUTC((int) $m['obsTime']) : null;
            if (! $m || ! $obs || empty($m['fltCat'])) {
                $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => $m ? 'Meldung unvollständig' : 'keine aktuelle Meldung der Station'];

                continue;
            }
            if ($obs->lt(now()->subHours(2))) {
                $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'letzte Meldung älter als 2 Stunden ('.$obs->timezone('Europe/Vienna')->format('d.m.Y H:i').')'];

                continue;
            }
            $gust = isset($m['wgst']) ? (int) $m['wgst'] : null;
            $rows[] = $base + ['period' => $obs->format('Y-m-d\TH:i'), 'value' => (float) (['VFR' => 0, 'MVFR' => 1, 'IFR' => 2, 'LIFR' => 3][$m['fltCat']] ?? 0), 'payload' => [
                'icao' => $icao, 'name' => $name, 'lat' => $lat, 'lon' => $lon, 'category' => $m['fltCat'], 'visibility_mi' => $m['visib'] ?? null,
                'wind_kt' => isset($m['wspd']) ? (int) $m['wspd'] : null, 'gust_kt' => $gust, 'wx' => $m['wxString'] ?? null, 'observed' => $obs->toIso8601String(),
                'restricted' => $this->restricted($m['fltCat'], $m['wxString'] ?? null, $gust, $cfg['restricted']),
            ]];
            $ok++;
        }
        if ($ok === 0) {
            throw new RuntimeException('Flughafenwetter: keine aktuelle Meldung abrufbar');
        }

        return $rows;
    }

    /** Beschränkter Betrieb: Instrumentenflugwetter, Gewitter/Eisregen oder starke Böen. */
    public function restricted(string $category, ?string $wx, ?int $gust, array $rule): bool
    {
        if (in_array($category, $rule['categories'], true)) {
            return true;
        }
        foreach ($rule['wx'] as $code) {
            if ($wx !== null && str_contains($wx, $code)) {
                return true;
            }
        }

        return $gust !== null && $gust >= $rule['gust_kt'];
    }
}
