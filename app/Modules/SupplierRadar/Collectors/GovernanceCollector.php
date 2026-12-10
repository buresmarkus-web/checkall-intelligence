<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Weltbank, Worldwide Governance Indicators: „Politische Stabilität und Abwesenheit von Gewalt“ (Schätzwert −2,5 … +2,5, Jahreswert). Je Land der jüngste Jahreswert. */
class GovernanceCollector implements Collector
{
    public function collect(): array
    {
        $iso = array_keys(config('supplier.countries'));
        $url = config('freshradar.sources.governance_wgi.url');
        $r = Http::timeout(60)->retry(2, 2000, throw: false)->get($url, ['source' => 3, 'format' => 'json', 'date' => (now()->year - 4).':'.now()->year, 'per_page' => 3000]);
        if (! $r->successful() || ! is_array($r->json()) || ! isset($r->json()[1]) || ! is_array($r->json()[1])) {
            throw new RuntimeException('Weltbank WGI: '.($r->successful() ? 'unerwartetes Format' : 'HTTP '.$r->status()));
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
        if (count($latest) < 30) {
            throw new RuntimeException('Weltbank WGI: nur '.count($latest).' Länder mit Wert – Quelle unvollständig');
        }
        $rows = [];
        foreach ($iso as $c) {
            $rows[] = isset($latest[$c])
                ? ['subject_type' => 'country', 'subject_key' => $c, 'metric' => 'political_stability', 'period' => (string) $latest[$c]['year'], 'value' => $latest[$c]['value'], 'payload' => ['year' => $latest[$c]['year']]]
                : ['subject_type' => 'country', 'subject_key' => $c, 'metric' => 'political_stability', 'period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Kein Wert der Weltbank für dieses Land'];
        }

        return $rows;
    }
}
