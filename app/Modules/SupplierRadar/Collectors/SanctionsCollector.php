<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use XMLReader;

/**
 * EU-Sanktionsliste (konsolidiert, XML): zählt je Sanktionsprogramm die Einträge und ordnet Länderprogramme dem Land zu (config/supplier.php).
 * Ergebnis je Land mit Programm: Wert 1 (besteht), Zahl der Einträge im Payload. Länder ohne Programm: Wert 0 (Quelle erreichbar, kein Länderprogramm).
 * Nur Länderebene – KEIN Namensabgleich, kein Compliance-Screening.
 */
class SanctionsCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.sanctions_eu');
        $key = \App\Modules\FreshRadar\Services\Credentials::get('eu_sanctions');
        if ($key === null) {
            throw new RuntimeException('Kein Zugangswert für die EU-Sanktionsliste hinterlegt (Datenquellen → Zugang eintragen)');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'eusanc');
        try {
            $r = Http::timeout(180)->retry(2, 5000, throw: false)->withOptions(['sink' => $tmp])->get($cfg['url'], ['token' => $key]);
            if (! $r->successful()) {
                throw new RuntimeException('EU-Sanktionsliste: HTTP '.$r->status());
            }
            $counts = $this->count($tmp);
        } finally {
            @unlink($tmp);
        }
        if (array_sum($counts) < 500) {
            throw new RuntimeException('EU-Sanktionsliste: nur '.array_sum($counts).' Einträge gelesen – Quelle unvollständig');
        }
        $map = config('supplier.programmes');
        $byCountry = [];
        foreach ($counts as $prog => $n) {
            if (isset($map[$prog])) {
                $byCountry[$map[$prog]]['programmes'][$prog] = $n;
                $byCountry[$map[$prog]]['entries'] = ($byCountry[$map[$prog]]['entries'] ?? 0) + $n;
            }
        }
        $rows = [];
        foreach (array_unique(array_merge(array_keys(config('supplier.countries')), array_keys($byCountry))) as $c) {
            $d = $byCountry[$c] ?? null;
            $rows[] = ['subject_type' => 'country', 'subject_key' => $c, 'metric' => 'sanctions_regime', 'period' => 'current', 'value' => $d ? 1.0 : 0.0,
                'payload' => ['programmes' => $d['programmes'] ?? [], 'entries' => $d['entries'] ?? 0]];
        }

        return $rows;
    }

    /** @return array<string,int> Einträge je Programm-Code */
    private function count(string $file): array
    {
        $x = new XMLReader;
        if (! $x->open($file)) {
            throw new RuntimeException('EU-Sanktionsliste: Datei nicht lesbar');
        }
        $counts = [];
        while ($x->read()) {
            if ($x->nodeType === XMLReader::ELEMENT && $x->localName === 'regulation' && ($p = $x->getAttribute('programme')) !== null && $p !== '') {
                $counts[$p] = ($counts[$p] ?? 0) + 1;
            }
        }
        $x->close();

        return $counts;
    }
}
