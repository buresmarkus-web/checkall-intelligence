<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * BLE Marktpreisbericht Obst & Gemüse (Deutschland): wöchentliche Großhandelspreise je Erzeugnis und Herkunft
 * (Großmärkte Frankfurt, Hamburg, München, Berlin). Die Excel-Datei der jüngsten Woche wird auf der Berichtsseite gesucht.
 * Je Sorte: Durchschnitt der gemeldeten Sorten/Größen je Herkunft und Veränderung zur Vorwoche/zum Vorjahr
 * (nur aus Zeilen, die beide Werte haben, damit die Sortenmischung die Veränderung nicht verfälscht). Referenz, nicht im Score.
 */
class BleMarktpreiseCollector implements Collector
{
    private const COLS = ['year' => 'A', 'kw' => 'B', 'item' => 'D', 'variety' => 'E', 'origin' => 'F', 'vj' => 'H', 'vw' => 'J', 'aw' => 'K'];

    public function collect(): array
    {
        $cfg = config('freshradar.sources.ble_marktpreise');
        $page = Http::timeout(40)->retry(2, 2000, throw: false)->withUserAgent('Mozilla/5.0 (compatible; CHECKALL-Intelligence)')->get($cfg['url']);
        if (! $page->successful()) {
            throw new RuntimeException('BLE: Berichtsseite nicht erreichbar (HTTP '.$page->status().')');
        }
        $link = $this->latestLink($page->body());
        $file = Http::timeout(60)->retry(2, 2000, throw: false)->withUserAgent('Mozilla/5.0 (compatible; CHECKALL-Intelligence)')->get(str_starts_with($link, 'http') ? $link : $cfg['base_url'].$link);
        if (! $file->successful()) {
            throw new RuntimeException('BLE: Excel-Datei nicht abrufbar (HTTP '.$file->status().')');
        }

        $dir = storage_path('app/tmp');
        File::ensureDirectoryExists($dir, 0750);
        $path = $dir.'/ble-'.uniqid().'.xlsx';
        file_put_contents($path, $file->body());
        try {
            return $this->parse($path);
        } finally {
            @unlink($path);
        }
    }

    /** Link der Excel-Datei mit der höchsten Berichtswoche (z. B. Markt_Preisbericht47_26_Excel.xlsx = KW 47, Jahr 2026). */
    public function latestLink(string $html): string
    {
        preg_match_all('#href="([^"]*Markt_Preisbericht(\d+)_(\d+)_Excel\.xlsx[^"]*)"#i', $html, $m, PREG_SET_ORDER);
        if ($m === []) {
            throw new RuntimeException('BLE: keine Excel-Datei des Preisberichts gefunden (Seitenaufbau geändert?)');
        }
        usort($m, fn ($a, $b) => [(int) $b[3], (int) $b[2]] <=> [(int) $a[3], (int) $a[2]]);

        return html_entity_decode($m[0][1]);
    }

    /** @return list<array<string,mixed>> */
    public function parse(string $xlsxPath): array
    {
        $map = json_decode((string) file_get_contents(database_path('data/freshradar/ble_zuordnung.json')), true);
        unset($map['_hinweis']);

        $groups = [];
        $week = null;
        $seenHeader = false;
        foreach (XlsxRows::read($xlsxPath, 'BLE') as $row) {
            if (! $seenHeader) {
                if (($row['A'] ?? '') !== 'Jahr' || ($row['K'] ?? '') !== 'PreisAW' || ($row['D'] ?? '') !== 'Erzeugnis') {
                    throw new RuntimeException('BLE: Kopfzeile unerwartet (Spalten Jahr/Erzeugnis/PreisAW fehlen – Dateiaufbau geändert?)');
                }
                $seenHeader = true;

                continue;
            }
            $item = mb_strtolower(trim($row['D'] ?? ''));
            $conf = $map[$item] ?? null;
            if ($conf === null || ! isset($row['K']) || ! is_numeric($row['K']) || ! is_numeric($row['B'] ?? null)) {
                continue;
            }
            if (isset($conf['sorte_enthaelt']) && ! str_contains($row['E'] ?? '', $conf['sorte_enthaelt'])) {
                continue;
            }
            $w = sprintf('%04d-W%02d', (int) $row['A'], (int) $row['B']);
            $week = $week === null || $w > $week ? $w : $week;
            $groups[$conf['produkt']][$w]['unit'] = $conf['einheit'];
            $groups[$conf['produkt']][$w]['rows'][] = $row;
        }
        if (! $seenHeader) {
            throw new RuntimeException('BLE: Datei ist leer');
        }
        if ($week === null) {
            throw new RuntimeException('BLE: keine zuordenbaren Preise in der Datei');
        }

        $out = [];
        foreach ($groups as $key => $byWeek) {
            $w = $week;                       // nur die Berichtswoche; Sorten ohne Meldung in dieser Woche bleiben Lücke
            if (! isset($byWeek[$w])) {
                continue;
            }
            $rows = $byWeek[$w]['rows'];
            $origins = [];
            foreach ($rows as $r) {
                $origins[trim($r['F'] ?? '') ?: 'unbekannt'][] = $r;
            }
            $list = [];
            foreach ($origins as $origin => $rs) {
                $list[] = [
                    'origin' => $origin, 'n' => count($rs),
                    'price' => round($this->avg(array_column($rs, 'K')), 1),
                    'vw_pct' => $this->change($rs, 'J'), 'vj_pct' => $this->change($rs, 'H'),
                ];
            }
            usort($list, fn ($a, $b) => $b['n'] <=> $a['n']);
            $all = array_column($rows, 'K');
            $out[] = [
                'subject_type' => 'product', 'subject_key' => $key, 'metric' => 'ble_wholesale_price', 'period' => $w,
                'value' => round($this->avg($all), 1),
                'payload' => ['unit' => $byWeek[$w]['unit'], 'origins' => array_slice($list, 0, 6), 'rows' => count($rows)],
            ];
        }

        return $out;
    }

    /** @param list<string> $v */
    private function avg(array $v): float
    {
        return array_sum(array_map('floatval', $v)) / count($v);
    }

    /** Veränderung in % nur aus Zeilen mit beiden Werten; null, wenn kein Vergleich möglich (Lücke, keine 0). */
    private function change(array $rows, string $col): ?float
    {
        $now = $then = [];
        foreach ($rows as $r) {
            if (isset($r[$col]) && is_numeric($r[$col]) && (float) $r[$col] > 0) {
                $now[] = $r['K'];
                $then[] = $r[$col];
            }
        }
        if ($now === []) {
            return null;
        }

        return round(($this->avg($now) / $this->avg($then) - 1) * 100, 1);
    }
}
