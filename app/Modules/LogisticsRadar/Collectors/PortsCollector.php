<?php

namespace App\Modules\LogisticsRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use App\Modules\FreshRadar\Collectors\PortWatchCollector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * IMF PortWatch (Schicht Daily_Ports_Data): tägliche Schiffsanläufe je Hafen (Satelliten-AIS, geschätzt, etwa 1 Woche Verzug).
 * Je Hafen: 7-Tage-Schnitt und Abweichung zu den 28 Tagen davor. Zu wenig Verlauf = Datenlücke mit Grund, nie 0.
 */
class PortsCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.portwatch_ports');
        $ports = config('logistics.ports');
        $ids = "'".implode("','", array_keys($ports))."'";
        $since = now()->subDays(75)->format('Y-m-d');
        $byPort = [];
        for ($offset = 0; $offset < 10000; $offset += 2000) {
            // ArcGIS antwortet bei Überlast manchmal mit HTTP 200 und einem Fehlerobjekt statt Daten: bis zu 3 Versuche, dann mit Meldung des Dienstes abbrechen.
            $page = null;
            for ($try = 1; $try <= 3 && ! is_array($page); $try++) {
                $r = Http::timeout(60)->retry(2, 2000, throw: false)->get($cfg['url'], [
                    'where' => "portid IN ($ids) AND date >= timestamp '$since 00:00:00'",
                    'outFields' => 'portid,date,portcalls,portcalls_container', 'orderByFields' => 'date ASC,portid ASC',
                    'resultOffset' => $offset, 'resultRecordCount' => 2000, 'returnGeometry' => 'false', 'f' => 'json',
                ]);
                if (! $r->successful()) {
                    throw new RuntimeException('PortWatch Häfen: HTTP '.$r->status());
                }
                $page = $r->json('features');
                if (! is_array($page) && $try < 3) {
                    sleep(5 * $try);
                }
            }
            if (! is_array($page)) {
                $msg = $r->json('error.message') ?? $r->json('error.code');
                throw new RuntimeException('PortWatch Häfen: unerwartetes Format'.($msg ? ' (Dienst meldet: '.\Illuminate\Support\Str::limit((string) $msg, 120).')' : ''));
            }
            foreach ($page as $f) {
                $a = $f['attributes'] ?? [];
                if (isset($a['portid'], $a['date'], $a['portcalls'])) {
                    $day = is_numeric($a['date']) ? gmdate('Y-m-d', intdiv((int) $a['date'], 1000)) : substr((string) $a['date'], 0, 10);
                    $byPort[$a['portid']][$day] = [(int) $a['portcalls'], (int) ($a['portcalls_container'] ?? 0)];
                }
            }
            if (count($page) < 2000 && ! $r->json('exceededTransferLimit')) {
                break;
            }
        }

        $summ = new PortWatchCollector;
        $rows = [];
        foreach ($ports as $id => $name) {
            $base = ['subject_type' => 'port', 'subject_key' => $id, 'metric' => 'portcalls_7d_avg'];
            $days = $byPort[$id] ?? [];
            $s = $summ->summarize(array_map(fn ($v) => $v[0], $days));
            if ($s === null) {
                $rows[] = $base + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'zu wenig Verlauf (weniger als 21 Tage) für einen belastbaren Vergleich'];

                continue;
            }
            ksort($days);
            $cont = array_slice(array_map(fn ($v) => $v[1], $days), -7);
            $thr = $cfg['thresholds'];
            $flag = $s['avg28'] >= $thr['min_calls'] && $s['dev28_pct'] !== null && $s['dev28_pct'] <= -$thr['drop_pct'];
            $rows[] = $base + ['period' => $s['last_day'], 'value' => $s['avg7'], 'payload' => $s + ['name' => $name, 'container_avg7' => round(array_sum($cont) / max(1, count($cont)), 1), 'flag' => $flag]];
        }
        if (count(array_filter($rows, fn ($r) => ($r['status'] ?? 'ok') === 'ok')) === 0) {
            throw new RuntimeException('PortWatch Häfen: kein Hafen mit ausreichend Verlauf');
        }

        return $rows;
    }
}
