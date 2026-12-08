<?php

namespace App\Modules\CommodityRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * CommodityRadar: Gegenprüfung. Die IWF-Monatspreise (über FRED) dienen nur dem Vergleich mit der Weltbank-Reihe – sie fließen nicht in die Lage ein.
 * Nur Reihen mit gleicher Einheit (USD je Tonne). Fehlende Werte sind Lücken, nie 0.
 */
class ImfCrossCheckCollector implements Collector
{
    /** Rohstoff-Schlüssel (config/commodities.php) => FRED-Reihe des IWF */
    public const SERIES = [
        'kupfer' => 'PCOPPUSDM', 'aluminium' => 'PALUMUSDM', 'nickel' => 'PNICKUSDM', 'zink' => 'PZINCUSDM',
        'zinn' => 'PTINUSDM', 'blei' => 'PLEADUSDM', 'mais' => 'PMAIZMTUSDM', 'palmoel' => 'PPOILUSDM',
    ];

    public function collect(): array
    {
        $url = config('freshradar.sources.imf_crosscheck.url');
        $rows = [];
        $errors = [];
        foreach (self::SERIES as $key => $id) {
            try {
                $r = Http::timeout(30)->retry(2, 2000, throw: false)->get($url, ['id' => $id]);
                if (! $r->successful()) {
                    throw new RuntimeException('HTTP '.$r->status());
                }
                $pts = $this->parse($r->body(), $id);
                [$ym, $v] = end($pts);
                $rows[] = ['market' => 'EU', 'subject_type' => 'check', 'subject_key' => $key, 'metric' => 'price_usd', 'period' => $ym, 'value' => $v,
                    'payload' => ['series' => $id, 'points' => array_slice($pts, -6)]];
            } catch (\Throwable $e) {
                $errors[] = "$key: ".$e->getMessage();
                $rows[] = ['market' => 'EU', 'subject_type' => 'check', 'subject_key' => $key, 'metric' => 'price_usd', 'period' => 'aktuell',
                    'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen'];
            }
        }
        if (count($errors) === count(self::SERIES)) {
            throw new RuntimeException('Gegenprüfung: '.implode('; ', $errors));
        }

        return $rows;
    }

    /** @return list<array{0:string,1:float}> [YYYY-MM, Wert] aufsteigend */
    public function parse(string $csv, string $id): array
    {
        $lines = preg_split('/\R/', trim($csv));
        if (count($lines) < 3 || ! str_contains(strtoupper($lines[0]), strtoupper($id))) {
            throw new RuntimeException("unerwartetes Format (Spalte $id fehlt)");
        }
        $out = [];
        foreach (array_slice($lines, 1) as $line) {
            [$date, $val] = array_pad(explode(',', $line, 2), 2, '');
            if (preg_match('/^(\d{4}-\d{2})-\d{2}$/', $date, $m) && is_numeric($val)) {
                $out[] = [$m[1], (float) $val];
            }
        }
        if (count($out) < 2) {
            throw new RuntimeException('weniger als 2 Werte lesbar');
        }

        return $out;
    }
}
