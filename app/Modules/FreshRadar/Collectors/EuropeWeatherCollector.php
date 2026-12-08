<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Services\Credentials;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Open-Meteo: Vorhersage (14 Tage Regen und Temperatur, aktuelle Werte) für die Orte der Europakarte (config/wetter_europa.php).
 * Nur Anzeige (Wetterkarte), nicht im Score. Modellwerte, keine Messung. Mit Key läuft der kommerzielle Zugang (Entscheidung des Auftraggebers).
 * Fehlt ein Ort, steht eine Datenlücke mit Grund – nie 0.
 */
class EuropeWeatherCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.open_meteo_europe');
        $key = Credentials::get('open_meteo');
        $url = $key ? $cfg['url_commercial'] : $cfg['url'];
        $places = collect(config('wetter_europa.places'));
        $parser = new OpenMeteoCollector;
        $keys = $places->keys()->all();
        $base = fn (string $k) => ['subject_type' => 'place', 'subject_key' => $k, 'metric' => 'forecast14d', 'period' => 'next14d'];
        $gap = fn (string $why) => array_map(fn ($k) => $base($k) + ['value' => null, 'status' => 'gap', 'gap_reason' => $why], $keys);

        try {
            $query = [
                'latitude' => $places->map(fn ($p) => round($p[2], 3))->implode(','),
                'longitude' => $places->map(fn ($p) => round($p[3], 3))->implode(','),
                'daily' => 'precipitation_sum,temperature_2m_max,temperature_2m_min',
                'current' => 'temperature_2m,precipitation',
                'forecast_days' => 14, 'timezone' => 'auto',
            ];
            if ($key) {
                $query['apikey'] = $key;
            }
            $res = Http::timeout(60)->get($url, $query);
            if (! $res->successful()) {
                // Nur Statuscode und Grund der Gegenstelle – nie die Adresse (enthält ggf. den Key).
                throw new RuntimeException('HTTP '.$res->status().($res->json('reason') ? ': '.$res->json('reason') : ''));
            }
            $list = $parser->normalize($res->json());
            if (count($list) !== count($keys)) {
                throw new RuntimeException('Antwort unvollständig ('.count($list).' von '.count($keys).' Orten)');
            }
        } catch (Throwable $e) {
            throw new RuntimeException('Open-Meteo Europa: '.Credentials::redact($e->getMessage()));
        }

        $rows = [];
        $ok = 0;
        foreach ($keys as $i => $k) {
            $s = $parser->summarize($list[$i], $places[$k][1], $key ? 'commercial' : 'free');
            $rows[] = $s === null ? $base($k) + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Vorhersage unvollständig'] : $base($k) + ['value' => $s['precip14'], 'payload' => $s];
            $s !== null && $ok++;
        }
        if ($ok === 0) {
            throw new RuntimeException('Open-Meteo Europa: kein Ort mit vollständiger Vorhersage');
        }

        return $rows;
    }
}
