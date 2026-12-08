<?php

namespace App\Modules\CommodityRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use App\Modules\FreshRadar\Collectors\XlsxRows;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * CommodityRadar: Rohstoffpreise (Weltbank „Pink Sheet“, Excel, Monatswerte in nominalen US-Dollar) und Wechselkurse (EZB, monatlich).
 * Fehlende Werte der Quelle („…“) sind Lücken, nie 0. Ein Rohstoff ohne aktuellen Wert wird als Datenlücke gespeichert.
 */
class PinkSheetCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.wb_pinksheet');
        $path = $this->download($cfg);
        try {
            $rows = $this->parse($path);
        } finally {
            @unlink($path);
        }
        foreach (['USD', 'CHF'] as $cur) {
            try {
                $rows[] = $this->fx($cur, $cfg['fx_url']);
            } catch (\Throwable) {
                $rows[] = ['market' => 'EU', 'subject_type' => 'fx', 'subject_key' => $cur, 'metric' => 'per_eur', 'period' => 'aktuell',
                    'value' => null, 'status' => 'gap', 'gap_reason' => 'Wechselkurs nicht abrufbar'];
            }
        }

        return $rows;
    }

    private function download(array $cfg): string
    {
        $page = Http::timeout(40)->retry(2, 2000, throw: false)->get($cfg['url']);
        if (! $page->successful()) {
            throw new RuntimeException('Rohstoffpreise: Seite nicht erreichbar (HTTP '.$page->status().')');
        }
        $link = preg_match('#https://thedocs\.worldbank\.org/[^"\'\s]*CMO-Historical-Data-Monthly\.xlsx#i', $page->body(), $m) ? $m[0] : ($cfg['fallback_file'] ?? null);
        if (! $link) {
            throw new RuntimeException('Rohstoffpreise: kein Link zur Monatsdatei gefunden (Seitenaufbau geändert?)');
        }
        $file = Http::timeout(120)->retry(2, 3000, throw: false)->get($link);
        if (! $file->successful() || strlen($file->body()) < 1000 || ! str_starts_with($file->body(), 'PK')) {
            throw new RuntimeException('Rohstoffpreise: Monatsdatei nicht abrufbar oder keine Excel-Datei (HTTP '.$file->status().')');
        }
        $dir = storage_path('app/tmp');
        File::ensureDirectoryExists($dir, 0750);
        $path = $dir.'/pink-'.uniqid().'.xlsx';
        file_put_contents($path, $file->body());

        return $path;
    }

    /** @return list<array<string,mixed>> */
    public function parse(string $xlsxPath): array
    {
        $cfg = config('commodities');
        $keep = $cfg['months_kept'];

        // Preise
        $header = [];
        $table = [];   // Spalte => [[YYYY-MM, Wert], …]
        foreach (XlsxRows::read($xlsxPath, 'Rohstoffpreise', 'Monthly Prices') as $n => $row) {
            if ($n === 5) {
                $header = array_map(fn ($h) => $this->norm($h), $row);

                continue;
            }
            if (! isset($row['A']) || ! preg_match('/^(\d{4})M(\d{2})$/', trim($row['A']), $d)) {
                continue;
            }
            foreach ($row as $col => $v) {
                if ($col !== 'A' && is_numeric($v)) {
                    $table[$col][] = [$d[1].'-'.$d[2], (float) $v];
                }
            }
        }
        if ($header === [] || $table === []) {
            throw new RuntimeException('Rohstoffpreise: unerwartetes Format (Überschriften oder Werte fehlen)');
        }
        $byName = array_flip($header);
        $units = [];
        $out = [];
        $found = 0;
        foreach ($cfg['items'] as $key => $item) {
            $col = $byName[$item['series']] ?? null;
            $points = $col !== null ? array_slice($table[$col] ?? [], -$keep) : [];
            $col !== null && $found++;
            $last = $points ? end($points) : null;
            if ($last === null || $this->ageMonths($last[0]) > $cfg['max_age_months']) {
                $out[] = ['market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => $key, 'metric' => 'price_usd', 'period' => 'aktuell', 'value' => null,
                    'status' => 'gap', 'gap_reason' => $col === null ? 'Reihe in der Quelle nicht gefunden' : ($last === null ? 'keine Werte in der Quelle' : 'letzter Wert zu alt')];

                continue;
            }
            $out[] = ['market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => $key, 'metric' => 'price_usd', 'period' => $last[0], 'value' => $last[1],
                'payload' => ['points' => $points, 'per' => $item['per']]];
        }
        if ($found < count($cfg['items']) / 2) {
            throw new RuntimeException('Rohstoffpreise: weniger als die Hälfte der erwarteten Reihen gefunden (Dateiaufbau geändert?)');
        }

        return array_merge($out, $this->indices($xlsxPath, $cfg, $keep));
    }

    /** @return list<array<string,mixed>> */
    private function indices(string $path, array $cfg, int $keep): array
    {
        $names = [];
        $series = [];
        foreach (XlsxRows::read($path, 'Rohstoffindizes', 'Monthly Indices') as $n => $row) {
            if ($n >= 6 && $n <= 9) {
                foreach ($row as $col => $v) {
                    if ($col !== 'A' && $this->norm($v) !== '') {
                        $names[$col] = $this->norm($v);   // die tiefste beschriftete Zeile gewinnt
                    }
                }

                continue;
            }
            if ($n > 9 && isset($row['A']) && preg_match('/^(\d{4})M(\d{2})$/', trim($row['A']), $d)) {
                foreach ($row as $col => $v) {
                    if ($col !== 'A' && is_numeric($v)) {
                        $series[$col][] = [$d[1].'-'.$d[2], (float) $v];
                    }
                }
            }
        }
        $byName = array_flip($names);
        $out = [];
        foreach ($cfg['indices'] as $key => $idx) {
            $col = $byName[$idx['series']] ?? null;
            $points = $col !== null ? array_slice($series[$col] ?? [], -$keep) : [];
            $last = $points ? end($points) : null;
            $out[] = $last === null || $this->ageMonths($last[0]) > $cfg['max_age_months']
                ? ['market' => 'EU', 'subject_type' => 'index', 'subject_key' => $key, 'metric' => 'index_2010', 'period' => 'aktuell', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Index in der Quelle nicht gefunden oder zu alt']
                : ['market' => 'EU', 'subject_type' => 'index', 'subject_key' => $key, 'metric' => 'index_2010', 'period' => $last[0], 'value' => $last[1], 'payload' => ['points' => $points]];
        }

        return $out;
    }

    /** Monatsdurchschnitt: Einheiten der Fremdwährung je Euro (EZB). @return array<string,mixed> */
    private function fx(string $currency, string $baseUrl): array
    {
        $r = Http::timeout(30)->retry(4, 3000, throw: false)->get("$baseUrl/M.$currency.EUR.SP00.A", ['lastNObservations' => config('commodities.months_kept'), 'format' => 'csvdata']);
        if (! $r->successful()) {
            throw new RuntimeException("Wechselkurs $currency: HTTP ".$r->status());
        }
        $lines = preg_split('/\R/', trim($r->body()));
        $head = str_getcsv(array_shift($lines));
        $t = array_search('TIME_PERIOD', $head, true);
        $v = array_search('OBS_VALUE', $head, true);
        if ($t === false || $v === false) {
            throw new RuntimeException("Wechselkurs $currency: unerwartetes Format");
        }
        $points = [];
        foreach ($lines as $line) {
            $c = str_getcsv($line);
            if (isset($c[$t], $c[$v]) && preg_match('/^\d{4}-\d{2}$/', $c[$t]) && is_numeric($c[$v]) && (float) $c[$v] > 0) {
                $points[] = [$c[$t], (float) $c[$v]];
            }
        }
        if (count($points) < 2) {
            throw new RuntimeException("Wechselkurs $currency: zu wenige Werte");
        }
        $last = end($points);

        return ['market' => 'EU', 'subject_type' => 'fx', 'subject_key' => $currency, 'metric' => 'per_eur', 'period' => $last[0], 'value' => $last[1], 'payload' => ['points' => $points]];
    }

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', str_replace(['**', '*', '&amp;'], ['', '', '&'], html_entity_decode($s)))));
    }

    private function ageMonths(string $ym): int
    {
        [$y, $m] = array_map('intval', explode('-', $ym));

        return (int) ((now()->year - $y) * 12 + now()->month - $m);
    }
}
