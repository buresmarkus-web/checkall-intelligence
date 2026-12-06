<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Statistik Austria Open Data (CSV, Semikolon, Dezimalkomma): Verbraucherpreisindex Obst/Gemüse nach Gruppen (VPI)
 * und Großhandelspreisindex Obst/Gemüse/Kartoffeln (GHPI). Spalten werden nach Kopfzeile gelesen, nie nach Position.
 * Referenz, nicht im Score (Gruppenindizes schwanken stärker, der Score nutzt den Eurostat-Mixindex).
 */
class StatistikAustriaCollector implements Collector
{
    public function __construct(private string $source = 'statistik_vpi')
    {
    }

    public function collect(): array
    {
        $cfg = config("freshradar.sources.{$this->source}");
        $csv = $this->download($cfg['url']);

        return $this->source === 'statistik_ghpi' ? $this->ghpi($csv, $cfg) : $this->vpi($csv, $cfg);
    }

    private function vpi(array $csv, array $cfg): array
    {
        $groups = array_merge(['0116', '0117'], array_keys($cfg['groups']));
        $series = [];
        foreach ($csv as $r) {
            $code = str_replace('VPICOICOP18-', '', $r['C-VPICOICOP18_5-0'] ?? '');
            if (! in_array($code, $groups, true)) {
                continue;
            }
            $month = str_replace('VPIZR-', '', $r['C-VPIZR-0'] ?? '');
            $index = $this->num($r['F-VPIMZBM'] ?? null);
            if ($index === null || ! preg_match('/^\d{6}$/', $month)) {
                continue;
            }
            $series[$code][$month] = ['index' => $index, 'yoy' => $this->num($r['F-VPIPZVJM'] ?? null), 'mom' => $this->num($r['F-VPIPZVM'] ?? null)];
        }

        return $this->rows($series, 'vpi_index', 'vpi_group', fn ($v) => $v['index'], fn ($v) => ['yoy_pct' => $v['yoy'], 'mom_pct' => $v['mom']]);
    }

    private function ghpi(array $csv, array $cfg): array
    {
        $series = [];
        foreach ($csv as $r) {
            $group = str_replace('SDB_CPA20-', '', $r['C-SDB_CPA20-0'] ?? '');
            $month = str_replace('A10-', '', $r['C-A10-0'] ?? '');
            $v = $this->num($r['F-GPI25'] ?? null);
            if (! in_array($group, ['46311', 'GESAMT'], true) || $v === null || ! preg_match('/^\d{6}$/', $month)) {
                continue;
            }
            $series[$group][$month] = $v;
        }

        return $this->rows($series, 'ghpi_index', 'ghpi_group', fn ($v) => $v, fn ($v) => []);
    }

    private function rows(array $series, string $metric, string $type, \Closure $value, \Closure $payload): array
    {
        $rows = [];
        foreach ($series as $code => $months) {
            ksort($months);
            foreach (array_slice($months, -14, null, true) as $month => $v) {
                $rows[] = ['subject_type' => $type, 'subject_key' => (string) $code, 'metric' => $metric,
                    'period' => substr($month, 0, 4).'-'.substr($month, 4, 2), 'value' => $value($v), 'payload' => $payload($v)];
            }
        }
        if ($rows === []) {
            throw new RuntimeException('Statistik Austria: keine auswertbaren Zeilen (Dateiformat geändert?)');
        }

        return $rows;
    }

    /** @return list<array<string,string>> */
    private function download(string $url): array
    {
        $r = Http::timeout(60)->retry(2, 2000, throw: false)->withUserAgent('CHECKALL-Intelligence')->get($url);
        if (! $r->successful()) {
            throw new RuntimeException('Statistik Austria: HTTP '.$r->status());
        }
        $lines = preg_split('/\r\n|\r|\n/', trim($r->body()));
        $head = str_getcsv((string) array_shift($lines), ';');
        $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
        $out = [];
        foreach ($lines as $line) {
            $f = $line === '' ? [] : str_getcsv($line, ';');
            if (count($f) === count($head)) {
                $out[] = array_combine($head, $f);
            }
        }

        return $out;
    }

    private function num(?string $s): ?float
    {
        $t = trim((string) $s);

        return ($t === '' || $t === '-') ? null : (float) str_replace(',', '.', $t);
    }
}
