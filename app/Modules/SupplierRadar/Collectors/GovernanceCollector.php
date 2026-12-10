<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Weltbank: Worldwide Governance Indicators (politische Stabilität, Rechtsstaat, Korruptionskontrolle – Schätzwerte −2,5 … +2,5, Jahreswerte)
 * und Logistics Performance Index (1 = schwach … 5 = stark, nur Anzeige). Je Land der jüngste Jahreswert. Fehlt ein Wert: Lücke, nie 0.
 * Die politische Stabilität ist Pflicht (ohne sie bricht der Abruf ab); die übrigen Kennzahlen fehlen im Notfall als Lücke.
 */
class GovernanceCollector implements Collector
{
    /** metric => [Indikator, Quelle (null = Standard), Mindestzahl Länder] */
    private const INDICATORS = [
        'political_stability' => ['GOV_WGI_PV.EST', 3, 30],
        'rule_of_law' => ['GOV_WGI_RL.EST', 3, 0],
        'corruption_control' => ['GOV_WGI_CC.EST', 3, 0],
        'lpi' => ['LP.LPI.OVRL.XQ', null, 0],
    ];

    public function collect(): array
    {
        $iso = array_keys(config('supplier.countries'));
        $rows = [];
        foreach (self::INDICATORS as $metric => [$indicator, $source, $min]) {
            try {
                $latest = $this->latest($indicator, $source, $iso);
                if (count($latest) < $min) {
                    throw new RuntimeException('nur '.count($latest).' Länder mit Wert – Quelle unvollständig');
                }
                $why = 'Kein Wert der Weltbank für dieses Land';
            } catch (\Throwable $e) {
                if ($min > 0) {
                    throw new RuntimeException('Weltbank '.$indicator.': '.$e->getMessage());
                }
                $latest = [];
                $why = 'Abruf fehlgeschlagen: '.$e->getMessage();
            }
            foreach ($iso as $c) {
                $rows[] = isset($latest[$c])
                    ? ['subject_type' => 'country', 'subject_key' => $c, 'metric' => $metric, 'period' => (string) $latest[$c]['year'], 'value' => $latest[$c]['value'], 'payload' => ['year' => $latest[$c]['year']]]
                    : ['subject_type' => 'country', 'subject_key' => $c, 'metric' => $metric, 'period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => $why];
            }
        }

        return $rows;
    }

    /** @return array<string,array{year:int,value:float}> */
    private function latest(string $indicator, ?int $source, array $iso): array
    {
        $url = 'https://api.worldbank.org/v2/country/all/indicator/'.$indicator;
        $r = Http::timeout(60)->retry(2, 2000, throw: false)->get($url, array_filter(['source' => $source, 'format' => 'json', 'date' => (now()->year - 6).':'.now()->year, 'per_page' => 4000]));
        if (! $r->successful() || ! is_array($r->json()) || ! isset($r->json()[1]) || ! is_array($r->json()[1])) {
            throw new RuntimeException($r->successful() ? 'unerwartetes Format' : 'HTTP '.$r->status());
        }
        $latest = [];
        foreach ($r->json()[1] as $x) {
            $c = strtoupper((string) ($x['country']['id'] ?? ''));
            if (! in_array($c, $iso, true) || ! is_numeric($x['value'] ?? null)) {
                continue;
            }
            if (! isset($latest[$c]) || (int) $x['date'] > $latest[$c]['year']) {
                $latest[$c] = ['year' => (int) $x['date'], 'value' => (float) $x['value']];
            }
        }

        return $latest;
    }
}
