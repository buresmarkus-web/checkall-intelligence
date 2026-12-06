<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * NOAA Oceanic Niño Index (ONI): Textdatei mit festen Spalten „Saison Jahr Gesamt Anomalie“.
 * Gespeichert werden die letzten 12 Dreimonatswerte (Anomalie in °C). Phase und Stufe werden erst bei der Anzeige
 * aus den Schwellen der Konfiguration abgeleitet – nie als feste Aussage im Code.
 */
class EnsoCollector implements Collector
{
    public function collect(): array
    {
        $r = Http::timeout(30)->retry(2, 2000, throw: false)->get(config('freshradar.sources.enso.url'));
        if (! $r->successful()) {
            throw new RuntimeException('ENSO: HTTP '.$r->status());
        }
        preg_match_all('/^\s*([A-Z]{3})\s+(\d{4})\s+(-?[\d.]+)\s+(-?[\d.]+)\s*$/m', $r->body(), $m, PREG_SET_ORDER);
        if (count($m) < 4) {
            throw new RuntimeException('ENSO: unerwartetes Dateiformat');
        }

        $rows = [];
        foreach (array_slice($m, -12) as $line) {
            $rows[] = [
                'subject_type' => 'climate', 'subject_key' => 'enso', 'metric' => 'oni_anomaly',
                'period' => $line[2].'-'.$line[1], 'value' => (float) $line[4],
                'payload' => ['season' => $line[1], 'year' => (int) $line[2], 'total' => (float) $line[3]],
            ];
        }

        return $rows;
    }
}
