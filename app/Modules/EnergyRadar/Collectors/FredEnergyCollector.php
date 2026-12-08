<?php

namespace App\Modules\EnergyRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EnergyRadar: Weltmarktpreise Brent (täglich), Erdgas EU, Kohle, Uran (jeweils monatlich) über die CSV-Ausgabe der FRED (EIA/IMF-Reihen).
 * Reihen werden nacheinander abgerufen. Fällt eine Reihe aus, steht für sie eine Datenlücke (nie 0); fallen alle aus, ist der Lauf ein Fehler.
 */
class FredEnergyCollector implements Collector
{
    /** key => [FRED-Reihe, Einheit, Zeitreihe-Länge, veraltet nach Tagen] */
    public const SERIES = [
        'brent' => ['DCOILBRENTEU', 'USD/Fass', 400, 10],
        'gas_eu' => ['PNGASEUUSDM', 'USD/MMBtu', 26, 100],
        'coal' => ['PCOALAUUSDM', 'USD/t', 26, 100],
        'uranium' => ['PURANUSDM', 'USD/lb', 26, 100],
    ];

    public function collect(): array
    {
        $url = config('freshradar.sources.fred_energy.url');
        $rows = [];
        $errors = [];
        foreach (self::SERIES as $key => [$id, $unit, $keep, $staleDays]) {
            try {
                $r = Http::timeout(30)->retry(2, 2000, throw: false)->get($url, ['id' => $id]);
                if (! $r->successful()) {
                    throw new RuntimeException('HTTP '.$r->status());
                }
                $rows[] = $this->row($key, $id, $unit, $keep, $staleDays, $this->parse($r->body(), $id));
            } catch (\Throwable $e) {
                $errors[] = "$key: ".$e->getMessage();
                $rows[] = ['market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => $key, 'metric' => 'price', 'period' => 'aktuell',
                    'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen'];
            }
        }
        if (count($errors) === count(self::SERIES)) {
            throw new RuntimeException('Weltmarktpreise: '.implode('; ', $errors));
        }

        return $rows;
    }

    /** @return list<array{0:string,1:float}> aufsteigend nach Datum; fehlende Werte (".") entfallen */
    public function parse(string $csv, string $id): array
    {
        $lines = preg_split('/\R/', trim($csv));
        if (count($lines) < 3 || ! str_contains(strtoupper($lines[0]), strtoupper($id))) {
            throw new RuntimeException("unerwartetes Format (Spalte $id fehlt)");
        }
        $out = [];
        foreach (array_slice($lines, 1) as $line) {
            [$date, $val] = array_pad(explode(',', $line, 2), 2, '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && is_numeric($val)) {
                $out[] = [$date, (float) $val];
            }
        }
        if (count($out) < 2) {
            throw new RuntimeException('weniger als 2 Werte lesbar');
        }

        return $out;
    }

    private function row(string $key, string $id, string $unit, int $keep, int $staleDays, array $points): array
    {
        $points = array_slice($points, -$keep);
        [$date, $value] = end($points);

        return ['market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => $key, 'metric' => 'price', 'period' => $date,
            'value' => round($value, 2), 'payload' => ['unit' => $unit, 'series' => $id, 'stale_after_days' => $staleDays, 'points' => $points]];
    }
}
