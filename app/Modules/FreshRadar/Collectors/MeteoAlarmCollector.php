<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * MeteoAlarm: amtliche Wetterwarnungen je Land.
 * Nur gültige Warnungen (onset <= jetzt <= expires), jede Warnung einmal (nicht je Sprachfassung),
 * ab Stufe Moderate. Wert je Land: 0 = Feed lieferbar, keine Warnung; 1 Moderate, 2 Severe, 3 Extreme.
 * Land mit Abruffehler = Datenlücke mit Grund (nie 0). Land ohne Feed erscheint gar nicht („nicht abgedeckt“).
 */
class MeteoAlarmCollector implements Collector
{
    private const SEVERITY = ['Moderate' => 1, 'Severe' => 2, 'Extreme' => 3];

    public function collect(): array
    {
        $feeds = config('freshradar.sources.meteoalarm.countries');
        $base = rtrim(config('freshradar.sources.meteoalarm.url'), '/');

        // Die Länder-Feeds sind mehrere MB groß. Alle gleichzeitig zu halten sprengte das Speicherlimit des Hosters (128 MB) und
        // beendete den ganzen Abruf mit einem Abbruchfehler. Deshalb in kleinen Gruppen, Warnung für Warnung lesen (Stream) und sofort freigeben.
        $rows = [];
        $ok = 0;
        foreach (array_chunk($feeds, 4, true) as $group) {
            $responses = Http::pool(function (Pool $pool) use ($group, $base) {
                foreach ($group as $iso => $slug) {
                    $pool->as($iso)->timeout(30)->get("$base/feeds-$slug");
                }
            });
            foreach ($group as $iso => $slug) {
                $res = $responses[$iso] ?? null;
                $row = ['subject_type' => 'country', 'subject_key' => $iso, 'metric' => 'warning_max_severity', 'period' => 'current'];
                try {
                    // Der Warndienst antwortet unter Last gelegentlich mit HTTP 5xx/429: bis zu 2 Wiederholungen einzeln, mit Pause.
                    for ($try = 0; $try < 2 && $this->retryable($res); $try++) {
                        sleep((int) config('freshradar.collect.retry_pause', 2) * ($try + 1));
                        try {
                            $res = Http::timeout(60)->get("$base/feeds-$slug");
                        } catch (Throwable $e) {
                            $res = $e;
                        }
                    }
                    if ($res instanceof Throwable || $res === null) {
                        throw new RuntimeException('keine Antwort');
                    }
                    if (! $res->successful()) {
                        throw new RuntimeException('HTTP '.$res->status());
                    }
                    $body = $res->body();
                    if (! str_contains($body, '"warnings"')) {
                        throw new RuntimeException('unerwartetes Format');
                    }
                    // Warnung für Warnung lesen statt die ganze Datei (Deutschland: > 7 MB) als Array zu laden.
                    $rows[] = $row + $this->summarize(\JsonMachine\Items::fromString($body, ['pointer' => '/warnings', 'decoder' => new \JsonMachine\JsonDecoder\ExtJsonDecoder(true)]));
                    $ok++;
                } catch (Throwable $e) {
                    $rows[] = $row + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
                }
                unset($responses[$iso], $res, $body);
            }
            unset($responses);
            gc_collect_cycles();
        }

        if ($ok === 0) {
            throw new RuntimeException('MeteoAlarm: kein Länder-Feed abrufbar');
        }

        return $rows;
    }

    private function retryable(mixed $res): bool
    {
        return $res === null || $res instanceof Throwable || $res->status() >= 500 || $res->status() === 429;
    }

    /** @return array{value:float,payload:array} */
    public function summarize(iterable $warnings, ?Carbon $now = null): array
    {
        $now ??= now();
        $seen = [];
        $max = 0;
        $types = [];
        $areas = [];
        $next48 = 0;

        foreach ($warnings as $w) {
            $alert = $w['alert'] ?? [];
            $id = $alert['identifier'] ?? null;
            if ($id === null || isset($seen[$id])) {
                continue;
            }
            $best = null;
            foreach ($alert['info'] ?? [] as $info) {
                $sev = self::SEVERITY[$info['severity'] ?? ''] ?? 0;
                if ($best === null || $sev > $best['sev']) {
                    $best = ['sev' => $sev, 'info' => $info];
                }
            }
            if ($best === null || $best['sev'] === 0) {
                continue;
            }
            $info = $best['info'];
            $onset = isset($info['onset']) ? Carbon::parse($info['onset']) : null;
            $expires = isset($info['expires']) ? Carbon::parse($info['expires']) : null;
            if ($expires === null || $expires->lt($now)) {
                continue; // abgelaufen oder ohne Ablaufzeit: nicht als aktuell werten
            }
            if ($onset !== null && $onset->gt($now)) {
                if ($onset->lte($now->copy()->addHours(48))) {
                    $seen[$id] = true;
                    $next48++;
                }

                continue;
            }
            $seen[$id] = true;
            $max = max($max, $best['sev']);
            $types[$info['event'] ?? 'unbekannt'] = true;
            foreach ($info['area'] ?? [] as $a) {
                $areas[$a['areaDesc'] ?? '?'] = true;
            }
        }

        return [
            'value' => (float) $max,
            'payload' => [
                'active_count' => count($seen) - $next48,
                'next_48h_count' => $next48,
                'areas' => array_slice(array_keys($areas), 0, 100),
                'types' => array_keys($types),
            ],
        ];
    }
}
