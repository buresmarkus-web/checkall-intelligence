<?php

namespace App\Modules\FreshRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Deutscher Wetterdienst: amtliche Wetterwarnungen für Deutschland je Bundesland (Quelle „Deutscher Wetterdienst“).
 * Stufen: 1 = Wetterwarnung, 2 = markante Wetterwarnung, 3 = Unwetterwarnung, 4 = extreme Unwetterwarnung. Berücksichtigt werden Warnungen, die gerade gelten
 * oder innerhalb der nächsten 24 Stunden beginnen. Je Bundesland immer eine Zeile (Wert = höchste Stufe, 0 = keine Warnung), solange die Quelle erreichbar ist.
 */
class DwdWarningsCollector implements Collector
{
    public const STATES = [
        'Baden-Württemberg' => 'BW', 'Bayern' => 'BY', 'Berlin' => 'BE', 'Brandenburg' => 'BB', 'Bremen' => 'HB', 'Hamburg' => 'HH', 'Hessen' => 'HE', 'Mecklenburg-Vorpommern' => 'MV',
        'Niedersachsen' => 'NI', 'Nordrhein-Westfalen' => 'NW', 'Rheinland-Pfalz' => 'RP', 'Saarland' => 'SL', 'Sachsen' => 'SN', 'Sachsen-Anhalt' => 'ST', 'Schleswig-Holstein' => 'SH', 'Thüringen' => 'TH',
    ];

    public function collect(): array
    {
        $r = Http::timeout(40)->retry(2, 2000, throw: false)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(config('freshradar.sources.dwd_warnings.url'));
        if (! $r->successful()) {
            throw new RuntimeException('DWD: HTTP '.$r->status());
        }
        // Die Datei ist JSONP: warnWetter.loadWarnings({...});
        if (! preg_match('/^[^({]*\((\{.*\})\)\s*;?\s*$/s', trim($r->body()), $m) || ! is_array($data = json_decode($m[1], true)) || ! is_array($data['warnings'] ?? null)) {
            throw new RuntimeException('DWD: unerwartetes Format (Feld "warnings" fehlt)');
        }
        $now = now()->getTimestampMs();
        $horizon = $now + 24 * 3600 * 1000;
        $by = [];
        foreach ($data['warnings'] as $list) {
            foreach ((array) $list as $w) {
                $state = $w['state'] ?? null;
                if (! isset(self::STATES[$state]) || ! is_numeric($w['level'] ?? null)) {
                    continue;
                }
                $start = (int) ($w['start'] ?? 0);
                $end = (int) ($w['end'] ?? PHP_INT_MAX);
                if ($end < $now || $start > $horizon) {
                    continue;   // abgelaufen oder erst später
                }
                $lv = (int) $w['level'];
                $by[$state]['count'] = ($by[$state]['count'] ?? 0) + 1;
                $by[$state]['max'] = max($by[$state]['max'] ?? 0, $lv);
                $name = mb_convert_case(mb_strtolower((string) ($w['event'] ?? 'Warnung')), MB_CASE_TITLE);
                $by[$state]['events'][$name] = max($by[$state]['events'][$name] ?? 0, $lv);
            }
        }
        $rows = [];
        foreach (self::STATES as $state => $code) {
            $b = $by[$state] ?? null;
            $events = $b ? $b['events'] : [];
            arsort($events);
            $rows[] = ['subject_type' => 'state', 'subject_key' => 'DE-'.$code, 'metric' => 'warning_level', 'period' => 'current', 'value' => (float) ($b['max'] ?? 0), 'valid_until' => now()->addHours(3),
                'payload' => ['state' => $state, 'count' => $b['count'] ?? 0, 'events' => array_slice(array_keys($events), 0, 4)]];
        }

        return $rows;
    }
}
