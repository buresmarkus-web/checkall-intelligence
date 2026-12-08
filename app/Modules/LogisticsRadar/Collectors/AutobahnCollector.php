<?php

namespace App\Modules\LogisticsRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Autobahn GmbH (Deutschland, offene Daten): je Fernstraße aktuelle Baustellen, Streckensperrungen und Verkehrsmeldungen (Stau, Unfall, angespannte Lage).
 * Gezählt wird nur, was jetzt gilt (nicht „künftig“). Fällt eine Straße aus, ist sie eine Datenlücke – andere bleiben.
 */
class AutobahnCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.autobahn_api');
        $roads = config('logistics.roads');
        $services = ['roadworks', 'closure', 'warning'];
        $res = Http::pool(function (Pool $pool) use ($roads, $services, $cfg) {
            foreach ($roads as $road) {
                foreach ($services as $svc) {
                    $pool->as("$road|$svc")->timeout(30)->get(rtrim($cfg['url'], '/')."/$road/services/$svc");
                }
            }
        });
        $rows = [];
        $ok = 0;
        foreach ($roads as $road) {
            $base = ['subject_type' => 'road', 'subject_key' => $road, 'metric' => 'traffic_counts', 'period' => 'current'];
            try {
                $c = [];
                foreach ($services as $svc) {
                    $r = $res["$road|$svc"] ?? null;
                    if ($r instanceof \Throwable || $r === null || ! $r->successful() || ! is_array($r->json($svc))) {
                        throw new RuntimeException("$svc nicht abrufbar");
                    }
                    $c[$svc] = $this->count($svc, $r->json($svc));
                }
                $rows[] = $base + ['value' => (float) $c['closure'], 'payload' => ['roadworks' => $c['roadworks'], 'closures' => $c['closure'], 'warnings' => $c['warning']]];
                $ok++;
            } catch (\Throwable $e) {
                $rows[] = $base + ['value' => null, 'status' => 'gap', 'gap_reason' => $e->getMessage()];
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('Autobahn GmbH: keine Straße abrufbar');
        }

        return $rows;
    }

    /** Was jetzt gilt: Baustellen/Meldungen ohne „künftig“; Streckensperrungen nur echte Sperrungen (nicht einzelne Auf-/Abfahrten). */
    public function count(string $svc, array $items): int
    {
        return count(array_filter($items, function ($i) use ($svc) {
            if (filter_var($i['future'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return false;
            }

            return $svc !== 'closure' || ($i['display_type'] ?? '') === 'CLOSURE';
        }));
    }
}
