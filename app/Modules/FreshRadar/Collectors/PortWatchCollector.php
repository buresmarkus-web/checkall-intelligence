<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * IMF PortWatch: tägliche Schiffsdurchfahrten an Seewegs-Engstellen (Satelliten-AIS, geschätzt, etwa 1 Woche Verzug).
 * Je Engstelle: 7-Tage-Schnitt, Abweichung zu den 28 Tagen davor und zum Vorjahreszeitraum.
 * Referenz, nicht im Score.
 */
class PortWatchCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.portwatch');
        $names = array_keys($cfg['chokepoints']);
        $in = "'".implode("','", array_map(fn ($n) => str_replace("'", "''", $n), $names))."'";
        $since = now()->subDays(400)->format('Y-m-d');

        $features = [];
        for ($offset = 0; $offset < 10000; $offset += 2000) {
            $r = Http::timeout(60)->retry(2, 2000, throw: false)->get($cfg['url'], [
                'where' => "portname IN ($in) AND date >= timestamp '$since 00:00:00'",
                'outFields' => 'portname,date,n_total', 'orderByFields' => 'date ASC,portname ASC',
                'resultOffset' => $offset, 'resultRecordCount' => 2000, 'returnGeometry' => 'false', 'f' => 'json',
            ]);
            if (! $r->successful()) {
                throw new RuntimeException('PortWatch: HTTP '.$r->status());
            }
            $page = $r->json('features');
            if (! is_array($page)) {
                throw new RuntimeException('PortWatch: unerwartetes Format');
            }
            array_push($features, ...$page);
            if (count($page) < 2000 && ! $r->json('exceededTransferLimit')) {
                break;
            }
        }

        $byPort = [];
        foreach ($features as $f) {
            $a = $f['attributes'] ?? [];
            if (isset($a['portname'], $a['date'], $a['n_total'])) {
                // „date“ kommt als Text „YYYY-MM-DD“, ältere Ebenen lieferten Millisekunden – beides akzeptieren.
                $day = is_numeric($a['date']) ? gmdate('Y-m-d', intdiv((int) $a['date'], 1000)) : substr((string) $a['date'], 0, 10);
                $byPort[$a['portname']][$day] = (int) $a['n_total'];
            }
        }

        $rows = [];
        foreach ($cfg['chokepoints'] as $name => $label) {
            $s = $this->summarize($byPort[$name] ?? []);
            $base = ['subject_type' => 'chokepoint', 'subject_key' => $name, 'metric' => 'transits_7d_avg'];
            $rows[] = $s === null
                ? $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'zu wenig Historie (weniger als 21 Tage) für einen belastbaren Vergleich']
                : $base + ['period' => $s['last_day'], 'value' => $s['avg7'], 'payload' => $s + ['label' => $label, 'flag' => $this->flag($s, $cfg['thresholds'])]];
        }
        if (count(array_filter($rows, fn ($r) => ($r['status'] ?? 'ok') === 'ok')) === 0) {
            throw new RuntimeException('PortWatch: keine auswertbare Engstelle');
        }

        return $rows;
    }

    /** @param array<string,int> $days Tag => Durchfahrten */
    public function summarize(array $days): ?array
    {
        ksort($days);
        $values = array_values($days);
        $n = count($values);
        if ($n < 21) {
            return null;
        }
        $avg7 = array_sum(array_slice($values, -7)) / 7;
        $before = array_slice($values, max(0, $n - 35), min(28, $n - 7));
        $avg28 = $before ? array_sum($before) / count($before) : 0;
        $dev28 = $avg28 > 0 ? round(($avg7 / $avg28 - 1) * 100, 1) : null;

        $lastDay = array_key_last($days);
        $end = strtotime($lastDay);
        $lastYear = [];
        foreach ($days as $d => $v) {
            $diff = ($end - strtotime($d)) / 86400;
            if ($diff >= 362 && $diff <= 368) {
                $lastYear[] = $v;
            }
        }
        $avgYear = count($lastYear) >= 5 ? array_sum($lastYear) / count($lastYear) : null;

        return [
            'last_day' => $lastDay, 'avg7' => round($avg7, 1), 'avg28' => round($avg28, 1), 'dev28_pct' => $dev28,
            'avg_last_year' => $avgYear !== null ? round($avgYear, 1) : null,
            'dev_year_pct' => $avgYear ? round(($avg7 / $avgYear - 1) * 100, 1) : null,
        ];
    }

    private function flag(array $s, array $t): bool
    {
        return ($s['dev28_pct'] !== null && abs($s['dev28_pct']) >= $t['vs_28_days_pct'])
            || ($s['dev_year_pct'] !== null && abs($s['dev_year_pct']) >= $t['vs_last_year_pct']);
    }
}
