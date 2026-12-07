<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Observation as O;
use App\Modules\FreshRadar\Models\Product;
use Carbon\CarbonInterface;

/**
 * Referenzangaben je Sorte (Preise, Klima, Bestätigungen). Nur Anzeige, nie im Score.
 * Jede Angabe nennt Quelle und Stand; was fehlt, wird nicht ersetzt.
 *
 * @phpstan-type Item array{title:string,text:string,source:string,asof:?string,url:?string,note:?string}
 */
class ReferenceData
{
    /** @return list<array<string,?string>> */
    public function forProduct(Product $p, array $result): array
    {
        $region = $result['region'] ?? null;
        $iso = $region['country'] ?? null;
        $country = $iso ? Country::find($iso) : null;

        // Großhandelspreis Wien (AMA) und Statistik Austria gelten nur für den Markt Österreich.
        $at = \App\Support\Market::current() === 'AT';

        return array_values(array_filter([
            $at ? $this->ama($p, $country) : null,
            $this->dgAgri($p, $iso),
            $at ? $this->vpi($p) : null,
            $at ? $this->ghpi() : null,
            $this->enso($iso),
            $this->jrc($country),
            $this->geosphere($p, $region),
        ]));
    }

    /** Klima & Seewege für die Übersicht. @return array{enso:?array,chokepoints:list<array>} */
    public function climate(): array
    {
        $e = O::where('source_key', 'enso')->orderByDesc('period')->orderByDesc('id')->get()->first();
        $enso = null;
        if ($e) {
            $levels = config('freshradar.sources.enso.levels');
            $phase = 'neutral';
            $label = null;
            foreach ($levels as $l) {
                if ($e->value >= $l['min']) {
                    [$phase, $label] = ['El Niño', $l['label']];
                    break;
                }
                if ($e->value <= -$l['min']) {
                    [$phase, $label] = ['La Niña', $l['label']];
                    break;
                }
            }
            $enso = ['phase' => $phase, 'level' => $label, 'value' => $e->value, 'season' => $e->payload['season'] ?? '', 'year' => $e->payload['year'] ?? null, 'asof' => $this->when($e->fetched_at)];
        }
        $points = O::where('source_key', 'portwatch')->where('status', 'ok')->get()->map(fn ($o) => [
            'label' => $o->payload['label'], 'avg7' => $o->payload['avg7'], 'dev28' => $o->payload['dev28_pct'],
            'dev_year' => $o->payload['dev_year_pct'], 'flag' => $o->payload['flag'], 'day' => $o->payload['last_day'],
        ])->sortByDesc('flag')->values()->all();

        return ['enso' => $enso, 'chokepoints' => $points];
    }

    private function ama(Product $p, ?Country $country): ?array
    {
        $rows = O::where('source_key', 'ama')->where('status', 'ok')->orderByDesc('period')->get()
            ->filter(fn ($o) => AmaNames::matches($p->key, explode('|', $o->subject_key)[0]));
        if ($rows->isEmpty()) {
            return null;
        }
        $latest = $rows->first()->period;
        $current = $rows->where('period', $latest);
        $origin = $country?->name_de;
        $pick = $current->first(fn ($o) => explode('|', $o->subject_key)[1] === $origin) ?? $current->first();
        [$name, $from] = explode('|', $pick->subject_key);
        $prev = $rows->where('subject_key', $pick->subject_key)->where('period', '<', $latest)->first();
        $change = $prev && $prev->value > 0 ? round(($pick->value - $prev->value) / $prev->value * 100, 1) : null;
        $fmt = fn ($v) => number_format($v, 2, ',', '.');

        return [
            'title' => 'Großhandelspreis Wien (AMA)',
            'text' => sprintf('%s aus %s: %s €/kg in %s', $name, $from, $fmt($pick->value), str_replace('-W', ' KW ', $latest))
                .($pick->payload['from'] !== null && $pick->payload['to'] !== null ? sprintf(' (Spanne %s–%s)', $fmt($pick->payload['from']), $fmt($pick->payload['to'])) : '')
                .($change !== null ? sprintf(', %s %% ggü. Vorwoche', ($change > 0 ? '+' : '').number_format($change, 1, ',', '.')) : '')
                .($from !== $origin && $origin ? " – für die aktuelle Herkunft ({$origin}) liegt keine Meldung vor" : ''),
            'source' => 'AMA Marktbericht, Ausgabe vom '.($pick->payload['issue'] ?? '?'),
            'asof' => $this->when($pick->fetched_at), 'url' => $pick->payload['report'] ?? null,
            'note' => 'Rohpreise, nicht im Score; nicht jede Sorte und Herkunft steht in jeder Ausgabe.',
        ];
    }

    private function dgAgri(Product $p, ?string $iso): ?array
    {
        $parts = [];
        $asof = null;
        foreach (array_unique(array_filter([\App\Support\Market::current(), $iso])) as $cc) {
            $o = O::where('source_key', 'dg_agri')->where('subject_key', "{$p->key}:$cc")->where('status', 'ok')->orderByDesc('period')->first();
            if ($o) {
                $parts[] = sprintf('%s: %s %s (%s, %s)', $cc, number_format($o->value, 2, ',', '.'), $o->payload['unit'] ?? '', $o->payload['stage'] ?? '', $o->period);
                $asof ??= $this->when($o->fetched_at);
            }
        }

        return $parts ? [
            'title' => 'EU-Preismeldung (DG AGRI)', 'text' => implode(' · ', $parts), 'source' => 'EU-Kommission, DG AGRI',
            'asof' => $asof, 'url' => config('freshradar.sources.dg_agri.website'), 'note' => 'Nur Anzeige; nicht jeder Mitgliedstaat meldet jede Sorte.',
        ] : null;
    }

    private function vpi(Product $p): ?array
    {
        $groups = config('freshradar.sources.statistik_vpi.groups');
        $code = $p->category === 'obst' ? '0116' : '0117';
        $name = $p->category === 'obst' ? 'Obst und Nüsse (gesamt)' : 'Gemüse, Knollengewächse, Kochbananen und Hülsenfrüchte (gesamt)';
        foreach ($groups as $c => $g) {
            if (in_array($p->key, $g['products'], true)) {
                [$code, $name] = [$c, $g['name']];
                break;
            }
        }
        $o = O::where('source_key', 'statistik_vpi')->where('subject_key', $code)->orderByDesc('period')->first();
        if (! $o || $this->monthsAgo($o->period) > 4) {
            return null;
        }

        return [
            'title' => 'Verbraucherpreisindex (Statistik Austria)',
            'text' => sprintf('%s: Index %s (%s), %s %% zum Vorjahr', $name, number_format($o->value, 1, ',', '.'), $o->period,
                ($o->payload['yoy_pct'] > 0 ? '+' : '').number_format((float) $o->payload['yoy_pct'], 1, ',', '.')),
            'source' => 'Statistik Austria, VPI Basis 2025', 'asof' => $this->when($o->fetched_at), 'url' => config('freshradar.sources.statistik_vpi.website'),
            'note' => 'Gruppenindex, nur Anzeige; die Zuordnung der Sorte zur Gruppe ist fachlich.',
        ];
    }

    private function ghpi(): ?array
    {
        $o = O::where('source_key', 'statistik_ghpi')->where('subject_key', '46311')->orderByDesc('period')->first();
        if (! $o || $this->monthsAgo($o->period) > 4) {
            return null;
        }

        return [
            'title' => 'Großhandelspreisindex (Statistik Austria)',
            'text' => sprintf('Obst, Gemüse, Kartoffeln: Index %s (%s), Basis 2025 = 100', number_format($o->value, 1, ',', '.'), $o->period),
            'source' => 'Statistik Austria, GHPI', 'asof' => $this->when($o->fetched_at), 'url' => config('freshradar.sources.statistik_ghpi.website'), 'note' => 'Für alle Sorten gleich, nur Anzeige.',
        ];
    }

    private function enso(?string $iso): ?array
    {
        $affected = config('freshradar.sources.enso.affected')[$iso] ?? null;
        $c = $this->climate()['enso'];
        if ($affected === null || $c === null || $c['phase'] !== 'El Niño' || ! in_array($c['level'], ['moderat', 'stark', 'sehr stark'], true)) {
            return null;
        }

        return [
            'title' => 'Klima-Treiber El Niño',
            'text' => sprintf('%ser El Niño (Index %s, %s %s). Typische Folgen für dieses Herkunftsland: %s.', ucfirst($c['level']),
                number_format($c['value'], 2, ',', '.'), $c['season'], $c['year'], $affected),
            'source' => 'NOAA Oceanic Niño Index', 'asof' => $c['asof'], 'url' => config('freshradar.sources.enso.website'),
            'note' => 'Allgemeine klimatologische Einschätzung, keine Prognose für diese Ernte.',
        ];
    }

    private function jrc(?Country $country): ?array
    {
        $o = O::where('source_key', 'jrc_mars')->orderByDesc('period')->first();
        if (! $o || ! $country || ! $country->name_en) {
            return null;
        }
        foreach ($o->payload['signals'] ?? [] as $s) {
            if (preg_match('/\b'.preg_quote($country->name_en, '/').'\b/i', $s['text'])) {
                return [
                    'title' => 'EU-Agrarmeteorologie (JRC MARS)',
                    'text' => sprintf('%s wird im Bulletin vom %s unter „Areas of concern“ genannt: %s', $country->name_de, $o->period, mb_substr($s['text'], 0, 220).(mb_strlen($s['text']) > 220 ? '…' : '')),
                    'source' => 'JRC MARS Bulletin', 'asof' => $this->when($o->fetched_at), 'url' => $o->payload['url'] ?? null,
                    'note' => 'Gegenprüfung durch eine zweite EU-Quelle, nicht im Score.',
                ];
            }
        }

        return null;
    }

    private function geosphere(Product $p, ?array $region): ?array
    {
        if (($region['type'] ?? '') !== 'at') {
            return null;
        }
        $o = O::where('source_key', 'geosphere')->where('subject_key', $region['label'])->where('status', 'ok')->first();
        if (! $o) {
            return null;
        }
        $texts = collect($o->payload['warnings'] ?? [])->pluck('text')->filter()->take(3)->implode(' · ');

        return [
            'title' => 'Wetterwarnungen Region (GeoSphere Austria)',
            'text' => ($o->value > 0 ? "{$o->value} Warnung(en) gelistet für ".($o->payload['municipality'] ?? $region['label']).($texts ? ": $texts" : '')
                : 'Keine Warnungen gelistet für '.($o->payload['municipality'] ?? $region['label'])),
            'source' => 'GeoSphere Austria', 'asof' => $this->when($o->fetched_at), 'url' => config('freshradar.sources.geosphere.website'),
            'note' => 'Regionale Ergänzung zur Länderwarnung (MeteoAlarm), nicht im Score.',
        ];
    }

    private function when(?CarbonInterface $t): ?string
    {
        return $t?->timezone('Europe/Vienna')->format('d.m.Y H:i');
    }

    private function monthsAgo(string $period): int
    {
        [$y, $m] = array_map('intval', explode('-', $period));

        return ((int) now()->year - $y) * 12 + ((int) now()->month - $m);
    }
}
