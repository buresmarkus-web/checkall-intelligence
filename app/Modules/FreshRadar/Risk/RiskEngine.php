<?php

namespace App\Modules\FreshRadar\Risk;

/**
 * FreshRadar Risk Engine (Methodik v3): reine Funktionen auf Eingangswerten + versionierter Konfiguration.
 * Kein Netzwerk, keine Datenbank. Fehlende Eingänge sind Lücken (null), nie 0.
 */
class RiskEngine
{
    public function __construct(private array $cfg)
    {
    }

    /** @return array<string,mixed> */
    public function evaluate(array $in): array
    {
        $dims = [
            'weather' => $this->weather($in),
            'events' => $this->events($in),
            'prices' => $this->prices($in),
            'import' => $this->import($in),
            'logistics' => $this->logistics($in),
            'quality' => $this->quality($in),
        ];

        $sum = 0.0;
        $max = 0.0;
        $coverage = 0.0;
        foreach ($dims as $k => &$d) {
            $d['key'] = $k;
            $d['label'] = $this->cfg['dimensions'][$k]['label'];
            $d['group'] = $this->cfg['dimensions'][$k]['group'];
            $d['max'] = $this->cfg['dimensions'][$k]['max'];
            if ($d['score'] !== null) {
                $d['score'] = round(min($d['max'], max(0, $d['score'])), 2);
                $d['share'] = round($d['score'] / $d['max'], 3);
                $sum += $d['score'];
                $max += $d['max'];
                $coverage += $d['status'] === 'partial' ? 0.5 : 1.0;
            } else {
                $d['share'] = null;
            }
        }
        unset($d);

        $acute = $this->groupShare($dims, 'acute');
        $structural = $this->groupShare($dims, 'structural');
        $score = $acute !== null ? round($acute * 100) : null;   // Lage-Wert 0–100
        $coverage = round($coverage / count($dims), 2);
        $level = $this->level($acute, $structural, $dims, $coverage);
        $impact = $this->impact($in);

        return [
            'methodology' => $this->cfg['version'],
            'score' => $score,
            'level' => $level,
            'coverage' => $coverage,
            'coverage_label' => $coverage >= $this->cfg['coverage']['high'] ? 'hoch' : ($coverage >= $this->cfg['coverage']['medium'] ? 'mittel' : 'eingeschränkt'),
            'acute' => $acute,
            'structural' => $structural,
            'vulnerability' => [
                'share' => $structural,
                'label' => $structural === null ? 'unbekannt' : ($structural >= $this->cfg['vulnerability']['high'] ? 'hoch' : ($structural >= $this->cfg['vulnerability']['medium'] ? 'mittel' : 'niedrig')),
            ],
            'dimensions' => $dims,
            'headline' => $this->headline($level, $dims, $structural),
            'drivers' => $this->drivers($dims),
            'positives' => $this->positives($in, $dims),
            'opportunities' => $this->opportunities($in),
            'impact' => $impact,
            'urgency' => $this->cfg['urgency'][$level][$impact['level']],
            'region' => $in['active'] ?? null,
            'region_note' => $in['region_note'] ?? null,
        ];
    }

    // ---------------------------------------------------------------- Dimensionen

    private function weather(array $in): array
    {
        $w = $in['weather'] ?? null;
        if (! is_array($w) || isset($w['gap'])) {
            return $this->gap($w['gap'] ?? 'keine Wetterwarndaten', 'MeteoAlarm');
        }
        if (isset($w['forecast'])) {
            return $this->forecastWeather($w['forecast'], $in);
        }
        $pts = $this->cfg['weather']['severity_points'][(int) $w['severity']] ?? 0;
        $names = [1 => 'gelb (Moderate)', 2 => 'orange (Severe)', 3 => 'rot (Extreme)'];

        return $this->ok($pts, $w['severity'] > 0
            ? "Amtliche Wetterwarnung bis Stufe {$names[(int) $w['severity']]} in {$in['active']['country_name']}".(($w['active_count'] ?? 0) ? " ({$w['active_count']} aktiv)" : '')
            : "Keine gültigen Wetterwarnungen in {$in['active']['country_name']}",
            'MeteoAlarm', $w['asof'] ?? null);
    }

    /** Ersatz ohne amtliche Warnquelle: Vorhersage der nächsten 7 Tage, nicht amtlich, gedeckelt. */
    private function forecastWeather(array $f, array $in): array
    {
        $c = $this->cfg['weather']['forecast'];
        $frost = $this->step((float) $f['frost_days'], $c['frost_days']);
        $heat = $this->step((float) $f['heat_days'], $c['heat_days']);
        $wind = $this->step((float) $f['max_wind_ms'], $c['wind_ms']);
        $pts = min($c['cap'], $frost + $heat + $wind);

        $parts = [];
        $f['frost_days'] > 0 && $parts[] = "Frost an {$f['frost_days']} Tag(en) (bis {$f['tmin']} °C)";
        $f['heat_days'] > 0 && $parts[] = "Hitze ≥ 35 °C an {$f['heat_days']} Tag(en) (bis {$f['tmax']} °C)";
        $this->step((float) $f['max_wind_ms'], $c['wind_ms']) > 0 && $parts[] = sprintf('starker Wind bis %d km/h (Mittel)', round($f['max_wind_ms'] * 3.6));
        $where = $in['active']['label'] ?? '';
        $d = $this->ok($pts, $parts
            ? 'Wettervorhersage (nicht amtlich) für '.$where.', nächste 7 Tage: '.implode(', ', $parts)
            : "Wettervorhersage (nicht amtlich) für $where: kein Frost, keine Hitze, kein Sturm in den nächsten 7 Tagen",
            'MET Norway (Vorhersage, keine amtliche Warnung)', $f['asof'] ?? null);
        $d['status'] = 'partial';
        $d['kind'] = 'forecast';
        $d['missing'] = [isset($f['fallback_reason'])
            ? $f['fallback_reason'].' – Ersatz durch Wettervorhersage, auf 2 Punkte begrenzt'
            : 'Keine amtliche Warnquelle für dieses Land – Ersatz durch Wettervorhersage, auf 2 Punkte begrenzt'];

        return $d;
    }

    private function events(array $in): array
    {
        $e = $in['events'] ?? null;
        if (! is_array($e) || isset($e['gap'])) {
            return $this->gap($e['gap'] ?? 'keine Ereignisdaten', 'GDACS');
        }
        $c = $this->cfg['events'];
        $points = min($c['cap'], ($e['red'] ?? 0) * $c['red'] + ($e['orange'] ?? 0) * $c['orange']) * $c['factor'];

        return $this->ok($points, (($e['red'] ?? 0) + ($e['orange'] ?? 0)) > 0
            ? "{$e['red']} rote, {$e['orange']} orange Katastrophenmeldung(en) in {$in['active']['country_name']}: ".implode('; ', array_slice($e['names'] ?? [], 0, 3))
            : "Keine laufenden Orange-/Rot-Ereignisse in {$in['active']['country_name']}",
            'GDACS', $e['asof'] ?? null);
    }

    private function import(array $in): array
    {
        $h = $in['hhi'] ?? null;
        if (! is_array($h) || isset($h['gap'])) {
            return $this->gap($h['gap'] ?? 'keine Importdaten', 'Eurostat Comext');
        }
        $top = $h['top'] ?? [];
        $first = array_key_first($top);
        $text = sprintf('Herkunftskonzentration (HHI %s)', number_format($h['value'], 2, ',', '.'))
            .($first ? ", größter Lieferant {$first} ".round($top[$first] * 100).' %' : '')
            .(! empty($in['group_position']) ? ' – Sammelposition, nicht sortenscharf' : '');

        return $this->ok($h['value'] * $this->cfg['import']['hhi_factor'], $text, 'Eurostat Comext', $h['period'] ?? null);
    }

    private function prices(array $in): array
    {
        $c = $this->cfg['prices'];
        $parts = [];
        $texts = [];
        $missing = [];

        $hicp = $in['hicp'] ?? null;
        if (is_array($hicp) && ! isset($hicp['gap'])) {
            $delta = (float) $hicp['value'];
            $eff = $c['mode'] === 'absolute' ? abs($delta) : max(0.0, $delta);
            $parts['hicp'] = min(4, $eff / $c['hicp_divisor']);
            $texts[] = sprintf('Verbraucherpreise %s %s %% zum Vorjahr (%s)', $in['category'] === 'obst' ? 'Obst' : 'Gemüse', $this->signed($delta), $hicp['period'] ?? 'Stand unbekannt');
        } else {
            $missing[] = 'Preisindex: '.($hicp['gap'] ?? 'keine Daten');
        }

        $fx = $in['fx'] ?? null;
        if (is_array($fx) && ! empty($fx['na'])) {
            // Euro-Herkunft: kein Währungsrisiko, aber auch kein Messwert – zählt nicht als belegter Teil (sonst entstünde eine stille Null).
        } elseif (is_array($fx) && ! isset($fx['gap'])) {
            $costRise = -(float) $fx['change_pct']; // fallender EUR-Kurs = teurer für den Käufer
            $eff = $c['mode'] === 'absolute' ? abs($costRise) : max(0.0, $costRise);
            $parts['fx'] = $this->step($eff, $c['fx_steps']);
            $texts[] = sprintf('%s: Einkaufskosten %s %% in 30 Tagen', $fx['currency'], $this->signed($costRise));
        } else {
            $missing[] = 'Wechselkurs: '.($fx['gap'] ?? 'keine Daten');
        }

        $p = $in['power'] ?? null;
        if (is_array($p) && ! isset($p['gap'])) {
            $eff = $c['mode'] === 'absolute' ? abs((float) $p['change_pct']) : max(0.0, (float) $p['change_pct']);
            $w = $in['storable'] ? $c['power_weight']['storable'] : $c['power_weight']['fresh'];
            $parts['power'] = $this->step($eff, $c['power_steps']) * $w;
            $texts[] = sprintf('Strompreis %s %s %% (Vorschau ggü. 7 Tage)', $in['market'] ?? 'AT', $this->signed((float) $p['change_pct']));
        } else {
            $missing[] = 'Strompreis: '.($p['gap'] ?? 'keine Daten');
        }

        if (array_key_exists('diesel', $in)) {   // fehlt der Eingang ganz, wird Diesel nicht bewertet (ältere Aufrufer/Tests)
            $d = $in['diesel'];
            if (is_array($d) && ! isset($d['gap'])) {
                $eff = $c['mode'] === 'absolute' ? abs((float) $d['change_pct']) : max(0.0, (float) $d['change_pct']);
                $parts['diesel'] = $this->step($eff, $c['diesel_steps']) * $c['diesel_weight'];
                $texts[] = sprintf('Diesel %s %s %% in %d Wochen (%s)', $in['market'] ?? 'AT', $this->signed((float) $d['change_pct']), $d['weeks'], $d['period']);
            } else {
                $missing[] = 'Dieselpreis: '.($d['gap'] ?? 'keine Daten');
            }
        }

        $asof = is_array($hicp) ? ($hicp['period'] ?? null) : null;
        if ($parts === []) {
            return $this->gap(implode('; ', $missing), 'Eurostat HICP, EZB, aWATTar, EU Oil Bulletin');
        }
        $d = $this->ok(array_sum($parts), implode('; ', $texts), 'Eurostat HICP, EZB, aWATTar, EU Oil Bulletin', $asof);
        if ($missing !== []) {
            $d['status'] = 'partial';
            $d['missing'] = $missing;
        }
        $d['parts'] = $parts;

        return $d;
    }

    private function logistics(array $in): array
    {
        $a = $in['active'];
        if (($a['type'] ?? null) === 'at') {
            return $this->ok(0, 'Heimische Ware aus '.$a['label'].' – kein Importweg', 'Stammdaten');
        }
        $c = $this->cfg['logistics'];
        $origin = $in['origin'] ?? $c['origin'];   // Bezugsort des Marktes (Wien, Frankfurt, Zürich)
        $km = $this->haversine($origin['lat'], $origin['lon'], $a['lat'], $a['lon']);
        $pts = $c['distance_max_points'];
        foreach ($c['distance_steps'] as $limit => $p) {
            if ($km < $limit) {
                $pts = $p;
                break;
            }
        }
        $notes = [round($km).' km'];
        if (! $a['eu']) {
            $pts += $c['non_eu'];
            $notes[] = 'Nicht-EU (Zoll/Grenze)';
        }
        if (($in['brenner'] ?? true) && ($a['country'] ?? null) === $c['brenner_country']) {
            $pts += $c['brenner'];
            $notes[] = 'Brenner-Route';
        }

        return $this->ok($pts, implode(', ', $notes).' ab '.$a['label'].(isset($in['origin']['label']) ? ' nach '.$in['origin']['label'] : ''), 'Berechnet aus Stammdaten');
    }

    private function quality(array $in): array
    {
        $base = $this->cfg['quality']['durability'][$in['durability']] ?? null;
        if ($base === null) {
            return $this->gap('Haltbarkeit nicht hinterlegt', 'Stammdaten');
        }
        $points = (float) $base;
        $text = 'Haltbarkeit '.$in['durability'];
        $source = 'Stammdaten';
        $asof = null;
        $missing = [];

        $e = $in['eppo'] ?? null;
        if (is_array($e) && ! isset($e['gap'])) {
            $c = $this->cfg['quality']['eppo'];
            $points += min($c['cap'], ((int) $e['count']) * $c['per_pest']);
            $text .= ', EPPO: '.($e['count'] > 0
                ? $e['count'].' neu regulierte(r) Schädling(e) in den letzten 2 Jahren ('.implode(', ', array_slice($e['names'] ?? [], 0, 3)).')'
                : 'keine neu regulierten Schädlinge');
            $source .= ', EPPO';
            $asof = $e['asof'] ?? null;
        } else {
            $missing[] = 'Pflanzenschutz (EPPO): '.($e['gap'] ?? 'keine Daten');
        }

        $r = $in['rasff'] ?? null;
        if (is_array($r) && ! isset($r['gap'])) {
            $c = $this->cfg['quality']['rasff'];
            $points += min($c['cap'], ((int) $r['count']) * $c['per_notification']);
            $text .= ', RASFF: '.($r['count'] > 0
                ? $r['count'].' Meldung(en) für '.$in['active']['country_name'].' in 30 Tagen (nur Länderzuordnung, nicht sortenscharf)'
                : 'keine Meldungen für '.$in['active']['country_name'].' in 30 Tagen');
            $source .= ', RASFF';
            $asof ??= $r['asof'] ?? null;
        } else {
            $missing[] = 'Lebensmittelwarnungen (RASFF): '.($r['gap'] ?? 'keine Daten');
        }

        $d = $this->ok($points, $text, $source, $asof);
        $d['status'] = 'partial';
        $d['missing'] = $missing;

        return $d;
    }

    // ---------------------------------------------------------------- Gesamtbewertung

    /** Lage aus den akuten Signalen; hohe Anfälligkeit hebt ein vorhandenes Signal um eine Stufe. */
    private function level(?float $acute, ?float $structural, array $dims, float $coverage): string
    {
        if ($acute === null) {
            return 'unclear';
        }
        $l = $this->cfg['levels'];
        $e = $this->cfg['escalation'];
        $signals = array_filter($dims, fn ($d) => $d['group'] === 'acute' && $d['share'] !== null);
        // Nur sortenspezifische Signale können allein eskalieren. Preise/Kosten gelten für alle Sorten gleich
        // und gehen nur in den Durchschnitt ein.
        $own = array_filter($signals, fn ($d) => in_array($d['key'], $e['escalating'], true));
        $hi = count(array_filter($own, fn ($d) => $d['share'] >= $e['elevated_share']));
        $mid = count(array_filter($own, fn ($d) => $d['share'] >= $e['watch_share']));

        // Dünne Basis (Wetter fehlt oder weniger als zwei akute Dimensionen mit Daten): nur ein einzelnes starkes Signal zählt,
        // der Durchschnittswert entscheidet dann nicht.
        // Ohne Wetterangabe (primäres akutes Signal) ist die aktuelle Lage nicht belegt.
        $thin = count($signals) < $e['min_acute_dimensions'] || ! isset($signals['weather']);
        $order = ['stable', 'watch', 'elevated', 'critical'];
        $i = match (true) {
            ! $thin && ($acute >= $l['critical'] || $hi >= $e['critical_count']) => 3,
            $hi >= $e['critical_count'] => 3,
            ! $thin && $acute >= $l['elevated'], $hi >= 1 => 2,
            ! $thin && $acute >= $l['watch'], $mid >= 1 => 1,
            default => 0,
        };
        if ($thin && $i === 0) {
            return 'unclear';
        }
        // Anfälligkeit hebt nur von „Beobachten“ auf „Erhöht“. „Kritisch“ braucht ein starkes aktuelles Signal allein.
        if ($i === 1 && $structural !== null && $structural >= $this->cfg['vulnerability']['high']) {
            $i++;
        }
        $level = $order[$i];

        // Fehlende Daten erzeugen nie gute Nachrichten; schlechte Nachrichten bleiben schlecht.
        if ($level === 'stable' && $coverage < $this->cfg['coverage']['medium']) {
            return 'unclear';
        }

        return $level;
    }

    private function groupShare(array $dims, string $group): ?float
    {
        $s = 0.0;
        $m = 0.0;
        foreach ($dims as $d) {
            if ($d['group'] === $group && $d['score'] !== null) {
                $s += $d['score'];
                $m += $d['max'];
            }
        }

        return $m > 0 ? round($s / $m, 2) : null;
    }

    /** Ein Satz, warum die Lage so ist – für die Übersicht, damit gut/schlecht sofort verständlich ist. */
    private function headline(string $level, array $dims, ?float $structural): string
    {
        $fragile = $structural !== null && $structural >= $this->cfg['vulnerability']['high'];
        if ($level === 'unclear') {
            if ($dims['weather']['score'] === null) {
                $reason = $dims['weather']['missing'][0] ?? 'Wetterdaten fehlen';

                return "Lage nicht belegt: Wetterdaten derzeit nicht verfügbar ($reason) – der Abruf wird automatisch wiederholt";
            }

            return 'Lage nicht belegt: zu wenige aktuelle Signale mit Daten';
        }
        $sig = array_filter($dims, fn ($d) => $d['group'] === 'acute' && $d['share'] !== null && $d['share'] > 0.2 && $d['key'] !== 'prices');
        usort($sig, fn ($a, $b) => $b['share'] <=> $a['share']);
        $texts = array_map(fn ($d) => $d['text'], array_slice($sig, 0, 2));
        $prices = $dims['prices'];
        if ($level === 'stable') {
            return 'Keine akuten Signale'.($fragile ? ' – aber strukturell anfällig' : '');
        }
        $cost = $prices['share'] !== null && $prices['share'] >= 0.5 ? 'hoher Kostendruck (Verbraucherpreise/Strom)' : null;
        if ($texts === [] && $prices['share'] !== null && $prices['share'] > 0.2) {
            return 'Kostendruck: '.$prices['text'];
        }
        if ($cost !== null && $texts !== []) {
            $texts[] = $cost;
        }

        return implode(' · ', $texts ?: ['Mehrere kleine Signale']).($fragile ? ' – zusätzlich strukturell anfällig' : '');
    }

    /** Haupttreiber: Dimensionen mit Anteil > 20 %, größte zuerst. */
    private function drivers(array $dims): array
    {
        $list = array_filter($dims, fn ($d) => $d['share'] !== null && $d['share'] > 0.2);
        usort($list, fn ($a, $b) => $b['share'] <=> $a['share']);

        return array_map(fn ($d) => ['key' => $d['key'], 'label' => $d['label'], 'share' => $d['share'], 'text' => $d['text']], array_values($list));
    }

    /** Gute Nachrichten, damit das Bild nicht einseitig ist. Nur belegte Aussagen. */
    private function positives(array $in, array $dims): array
    {
        $p = [];
        $country = $in['active']['country_name'] ?? '';
        if (($dims['weather']['status'] ?? '') === 'ok' && $dims['weather']['score'] === 0.0) {
            $p[] = "Keine amtlichen Wetterwarnungen in {$country}";
        }
        if (($dims['weather']['kind'] ?? '') === 'forecast' && $dims['weather']['score'] === 0.0) {
            $p[] = 'Wettervorhersage ohne Frost, Hitze oder Sturm (nicht amtlich)';
        }
        if (($dims['events']['status'] ?? '') === 'ok' && $dims['events']['score'] === 0.0) {
            $p[] = "Keine laufenden Katastrophen-Ereignisse in {$country}";
        }
        if (is_array($in['hhi'] ?? null) && ! isset($in['hhi']['gap']) && $in['hhi']['value'] < 0.25) {
            $p[] = 'Importherkunft breit gestreut (niedrige Konzentration)';
        }
        if (($in['durability'] ?? '') === 'lang') {
            $p[] = 'Gut lagerfähig (lange Haltbarkeit)';
        }
        if (($in['active']['type'] ?? '') === 'at') {
            $p[] = 'Heimische Saisonware – kurzer Weg';
        } elseif (($dims['logistics']['score'] ?? 9) <= 1 && $dims['logistics']['status'] === 'ok') {
            $p[] = 'Kurzer Transportweg';
        }

        return $p;
    }

    /**
     * Einkaufschancen bei fallenden Preisen. Bewusst außerhalb des Risiko-Scores: Ein Preisrückgang ist für den Einkauf
     * eine Chance, sagt aber nichts über die Verfügbarkeit. Nur belegte Werte, Lücken erzeugen keinen Hinweis.
     *
     * @return list<string>
     */
    private function opportunities(array $in): array
    {
        $c = $this->cfg['prices']['opportunity'];
        $o = [];

        $h = $in['hicp'] ?? null;
        if (is_array($h) && ! isset($h['gap']) && (float) $h['value'] <= $c['hicp_drop_pct']) {
            $t = sprintf('Verbraucherpreise sinken (%s %% zum Vorjahr, %s) – mögliche Einkaufschance; zur Verfügbarkeit sagt das nichts aus', $this->signed((float) $h['value']), $h['period'] ?? 'Stand unbekannt');
            if ((float) $h['value'] <= $c['extreme_drop_pct']) {
                $t .= '. Ungewöhnlich starker Rückgang: Ursache prüfen (Überangebot, Qualität oder schwache Nachfrage)';
            }
            $o[] = $t;
        }

        $fx = $in['fx'] ?? null;
        if (is_array($fx) && empty($fx['na']) && ! isset($fx['gap'])) {
            $costChange = -(float) $fx['change_pct'];
            if ($costChange <= $c['fx_cost_drop_pct']) {
                $o[] = sprintf('%s: Einkaufskosten %s %% in 30 Tagen – günstigerer Einkauf aus dieser Herkunft', $fx['currency'], $this->signed($costChange));
            }
        }

        $p = $in['power'] ?? null;
        if (is_array($p) && ! isset($p['gap']) && (float) $p['change_pct'] <= $c['power_drop_pct']) {
            $o[] = sprintf('Strompreis %s %s %% (Vorschau ggü. 7 Tage) – günstigere Kühlung und Lagerung', $in['market'] ?? 'AT', $this->signed((float) $p['change_pct']));
        }

        $dz = $in['diesel'] ?? null;
        if (is_array($dz) && ! isset($dz['gap']) && (float) $dz['change_pct'] <= $c['diesel_drop_pct']) {
            $o[] = sprintf('Diesel %s %s %% in %d Wochen – sinkende Transportkosten', $in['market'] ?? 'AT', $this->signed((float) $dz['change_pct']), $dz['weeks']);
        }

        return $o;
    }

    // ---------------------------------------------------------------- Wichtigkeit (Business Impact)

    private function impact(array $in): array
    {
        $c = $this->cfg['impact'];
        $gw = $in['market_weight'] ?? null;
        $hhi = (is_array($in['hhi'] ?? null) && ! isset($in['hhi']['gap'])) ? $in['hhi']['value'] : null;
        $alts = (int) ($in['alternatives'] ?? 0);

        $f = [
            'market' => $gw !== null ? ($gw - 1) / 4 : 0.5,
            'concentration' => $hhi ?? 0.5,
            'season' => $c['season'][$in['season_status'] ?? 'import'] ?? 0.4,
            'substitution' => 1 - min(1, $alts / 3),
        ];
        $sum = 0.0;
        foreach ($c['weights'] as $k => $w) {
            $sum += $w * $f[$k];
        }
        $score = (int) round(100 * min(1, max(0, $sum)));
        $known = ($gw !== null ? 1 : 0) + ($hhi !== null ? 1 : 0);

        return [
            'score' => $score,
            'level' => $score >= $c['levels']['high'] ? 'high' : ($score >= $c['levels']['mid'] ? 'mid' : 'low'),
            'confidence' => $known === 2 ? 'hoch' : ($known === 1 ? 'mittel' : 'eingeschränkt'),
            'market_weight' => $gw,
            'market_note' => $in['market_note'] ?? null,
            'neutral' => array_values(array_filter([$gw === null ? 'Marktgröße' : null, $hhi === null ? 'Herkunftskonzentration' : null])),
            'note' => 'Proxy aus Marktgröße, Herkunftskonzentration, Saison und Alternativen – keine Umsatzmessung.',
        ];
    }

    // ---------------------------------------------------------------- Helfer

    private function ok(float $score, string $text, string $source, ?string $asof = null): array
    {
        return ['score' => $score, 'status' => 'ok', 'text' => $text, 'source' => $source, 'asof' => $asof, 'missing' => []];
    }

    private function gap(string $reason, string $source): array
    {
        return ['score' => null, 'status' => 'gap', 'text' => 'Datenlücke: '.$reason, 'source' => $source, 'asof' => null, 'missing' => [$reason]];
    }

    private function step(float $value, array $steps): float
    {
        krsort($steps);
        foreach ($steps as $threshold => $points) {
            if ($value >= $threshold) {
                return (float) $points;
            }
        }

        return 0.0;
    }

    private function signed(float $v): string
    {
        return ($v > 0 ? '+' : '').number_format($v, 1, ',', '.');
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
