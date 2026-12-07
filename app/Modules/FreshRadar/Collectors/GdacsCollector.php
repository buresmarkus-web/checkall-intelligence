<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * GDACS: nur Alarmstufe Orange/Rot und laufende Ereignisse (iscurrent = true).
 * Je Ereignis und betroffenem Land eine Beobachtung; Wert = Orange 1, Rot 2.
 * Kein laufendes Ereignis ist ein gültiges Ergebnis (Quelle erreichbar), keine Datenlücke.
 */
class GdacsCollector implements Collector
{
    public function collect(): array
    {
        $response = Http::timeout(60)->retry(3, 3000, throw: false)
            ->get(config('freshradar.sources.gdacs.url'), [
                'alertlevel' => 'Orange;Red',
                'eventlist' => 'EQ;TC;FL;VO;DR;WF',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('GDACS: HTTP '.$response->status());
        }

        $features = $response->json('features');
        if (! is_array($features)) {
            throw new RuntimeException('GDACS: unerwartetes Format (Feld "features" fehlt)');
        }

        $rows = [];
        foreach ($features as $feature) {
            $p = $feature['properties'] ?? [];
            $level = $p['alertlevel'] ?? null;
            $current = filter_var($p['iscurrent'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (! $current || ! in_array($level, ['Orange', 'Red'], true)) {
                continue;
            }
            $period = ($p['eventtype'] ?? '?').'-'.($p['eventid'] ?? '?');
            foreach ($p['affectedcountries'] ?? [] as $country) {
                if (empty($country['iso2'])) {
                    continue;
                }
                $rows[] = [
                    'subject_type' => 'country',
                    'subject_key' => strtoupper($country['iso2']),
                    'metric' => 'gdacs_alert',
                    'period' => $period,
                    'value' => $level === 'Red' ? 2.0 : 1.0,
                    'valid_until' => ! empty($p['todate']) ? Carbon::parse($p['todate'])->endOfDay() : null,
                    'payload' => [
                        'name' => $p['name'] ?? null,
                        'eventtype' => $p['eventtype'] ?? null,
                        'alertlevel' => $level,
                        'from' => $p['fromdate'] ?? null,
                        'to' => $p['todate'] ?? null,
                        'report' => $p['url']['report'] ?? null,
                    ],
                ];
            }
        }

        return $rows;
    }
}
