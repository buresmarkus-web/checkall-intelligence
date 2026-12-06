<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Region;
use App\Modules\FreshRadar\Services\Credentials;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Open-Meteo: Vorhersage für 14 Tage (Niederschlag, Tmax, Tmin) und aktuelle Werte je Herkunftsregion – nur für die Wetterkarte (Anzeige, nicht im Score).
 * Mehrere Orte je Anfrage liefern eine Liste, ein einzelner Ort ein Objekt; es wird immer in eine Liste normalisiert und die Anzahl geprüft.
 * Es sind Modellwerte (Vorhersage bzw. Analyse), keine Stationsmessung. Mit Key läuft der kommerzielle Zugang, ohne Key der freie (nur nicht-kommerziell).
 */
class OpenMeteoCollector implements Collector
{
    private const CHUNK = 20;

    public function collect(): array
    {
        $cfg = config('freshradar.sources.open_meteo');
        $key = Credentials::get('open_meteo');
        $regions = Region::orderBy('id')->get()->unique('label')->values();
        if ($regions->isEmpty()) {
            throw new RuntimeException('Open-Meteo: keine Regionen vorhanden (Stammdaten nicht importiert?)');
        }
        $url = $key ? $cfg['url_commercial'] : $cfg['url'];

        $rows = [];
        $ok = 0;
        foreach ($regions->chunk(self::CHUNK) as $chunk) {
            $chunk = $chunk->values();
            $base = fn ($r) => ['subject_type' => 'region', 'subject_key' => $r->label, 'metric' => 'forecast14d', 'period' => 'next14d'];
            try {
                $query = [
                    'latitude' => $chunk->pluck('lat')->map(fn ($v) => round($v, 3))->implode(','),
                    'longitude' => $chunk->pluck('lon')->map(fn ($v) => round($v, 3))->implode(','),
                    'daily' => 'precipitation_sum,temperature_2m_max,temperature_2m_min',
                    'current' => 'temperature_2m,precipitation',
                    'forecast_days' => 14, 'timezone' => 'auto',
                ];
                if ($key) {
                    $query['apikey'] = $key;
                }
                $res = Http::timeout(40)->get($url, $query);
                if (! $res->successful()) {
                    // Nur Statuscode und Grund der Gegenstelle – nie die Adresse (enthält ggf. den Key).
                    throw new RuntimeException('HTTP '.$res->status().($res->json('reason') ? ': '.$res->json('reason') : ''));
                }
                $list = $this->normalize($res->json());
                if (count($list) !== $chunk->count()) {
                    throw new RuntimeException('Antwort unvollständig ('.count($list).' von '.$chunk->count().' Orten)');
                }
                foreach ($chunk as $i => $r) {
                    $row = $this->summarize($list[$i], $r->country_iso2, $key ? 'commercial' : 'free');
                    $rows[] = $row === null
                        ? $base($r) + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Vorhersage unvollständig']
                        : $base($r) + ['value' => $row['precip14'], 'payload' => $row];
                    $row !== null && $ok++;
                }
            } catch (Throwable $e) {
                foreach ($chunk as $r) {
                    $rows[] = $base($r) + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('Open-Meteo: keine Region abrufbar ('.($rows[0]['gap_reason'] ?? 'unbekannt').')');
        }

        return $rows;
    }

    /** Ein Ort = Objekt, mehrere = Liste → immer Liste. @return list<array> */
    public function normalize(mixed $json): array
    {
        if (! is_array($json)) {
            return [];
        }

        return array_key_exists('daily', $json) ? [$json] : array_values($json);
    }

    /** @return array<string,mixed>|null null, wenn ein Tag fehlt (keine Teilsummen aus lückenhaften Reihen) */
    public function summarize(array $loc, ?string $country, string $plan): ?array
    {
        $d = $loc['daily'] ?? null;
        foreach (['time', 'precipitation_sum', 'temperature_2m_max', 'temperature_2m_min'] as $k) {
            if (! is_array($d[$k] ?? null) || count($d[$k]) < 14) {
                return null;
            }
        }
        $days = array_slice($d['time'], 0, 14);
        $precip = array_slice($d['precipitation_sum'], 0, 14);
        $tmax = array_slice($d['temperature_2m_max'], 0, 14);
        $tmin = array_slice($d['temperature_2m_min'], 0, 14);
        if (in_array(null, $precip, true) || in_array(null, $tmax, true) || in_array(null, $tmin, true)) {
            return null;
        }
        $cur = $loc['current'] ?? [];

        return [
            'days' => $days, 'precip' => array_map('floatval', $precip), 'tmax' => array_map('floatval', $tmax), 'tmin' => array_map('floatval', $tmin),
            'current' => isset($cur['temperature_2m']) ? ['temp' => (float) $cur['temperature_2m'], 'precip' => isset($cur['precipitation']) ? (float) $cur['precipitation'] : null, 'time' => $cur['time'] ?? null] : null,
            'precip14' => round(array_sum($precip), 1), 'country' => $country, 'plan' => $plan,
        ];
    }
}
