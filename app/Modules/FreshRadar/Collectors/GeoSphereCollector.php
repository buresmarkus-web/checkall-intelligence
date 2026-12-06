<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Region;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * GeoSphere Austria: amtliche Wetterwarnungen je Anbauregion (Koordinate) in Österreich.
 * Gespeichert wird die Zahl der aktuell gelisteten Warnungen samt den Rohangaben der Warnungen.
 * Referenz (Anzeige im Detail): Die Warnstufen der österreichischen Warnungen fließen bereits über MeteoAlarm (Länderebene)
 * in die Lage ein; eine regionale Gewichtung folgt, sobald echte Warnungen als Beispiel vorliegen.
 */
class GeoSphereCollector implements Collector
{
    public function collect(): array
    {
        $regions = Region::where('type', 'anbau_at')->get();
        if ($regions->isEmpty()) {
            throw new RuntimeException('GeoSphere: keine österreichischen Anbauregionen (Stammdaten nicht importiert?)');
        }
        $url = config('freshradar.sources.geosphere.url');

        $rows = [];
        $ok = 0;
        foreach ($regions->chunk(6) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url) {
                foreach ($chunk as $r) {
                    $pool->as((string) $r->id)->timeout(30)->get($url, ['lat' => $r->lat, 'lon' => $r->lon]);
                }
            });
            foreach ($chunk as $r) {
                $base = ['subject_type' => 'region', 'subject_key' => $r->label, 'metric' => 'geosphere_warnings', 'period' => 'current'];
                try {
                    $res = $responses[(string) $r->id] ?? null;
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $warnings = $res->json('properties.warnings');
                    if (! is_array($warnings)) {
                        throw new RuntimeException('unerwartetes Format');
                    }
                    $rows[] = $base + [
                        'value' => count($warnings),
                        'payload' => [
                            'municipality' => $res->json('properties.location.properties.name'),
                            'warnings' => array_slice(array_map(fn ($w) => $w['properties'] ?? $w, $warnings), 0, 5),
                        ],
                    ];
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $base + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('GeoSphere: keine Region abrufbar');
        }

        return $rows;
    }
}
