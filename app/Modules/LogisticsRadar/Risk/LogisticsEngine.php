<?php

namespace App\Modules\LogisticsRadar\Risk;

/**
 * LogisticsRadar Risk Engine: reine Funktion (kein Datenbank-/Netzzugriff). Gleiche Eingabe + gleiche Konfiguration = gleiches Ergebnis.
 *
 * Eingabe je Verkehrsträger (fehlende Werte = null = Datenlücke):
 *  strasse: closures, warnings (Anzahl jetzt, beobachtete Autobahnen), diesel_week_pct, alarm_severity (höchste amtliche Warnstufe 0–3 im Markt | null)
 *  see:     ports_flagged, ports_total (Häfen mit Daten), chokepoints_flagged (Namen | null), brent_30d_pct
 *  binnen:  rhein ['ratio','station','high','count'] | null, donau ['low','total','high'] | null, diesel_week_pct
 *  luft:    airports_total (Flughäfen mit aktueller Meldung), airports_restricted (Anzahl mit beschränktem Betrieb), airports_names
 *  schiene: keine Eingabe (Datenlücke, Grund steht in der Konfiguration)
 */
class LogisticsEngine
{
    public function __construct(private array $cfg) {}

    public function assess(string $mode, array $in, string $impact = 'mid'): array
    {
        $def = $this->cfg['modes'][$mode];
        $dims = [];
        foreach ($def['dimensions'] as $d) {
            $dims[$d] = $this->{'dim'.ucfirst($d)}($in + ['_mode' => $mode]) + ['key' => $d, 'label' => $this->cfg['dimensions'][$d]['label'], 'max' => $this->cfg['dimensions'][$d]['max']];
        }
        $have = array_filter($dims, fn ($x) => $x['score'] !== null);
        $max = array_sum(array_column($have, 'max'));
        $score = array_sum(array_column($have, 'score'));
        $ratio = $max > 0 ? $score / $max : null;
        $level = 'unclear';
        if (count($have) >= ($def['min_dimensions'] ?? $this->cfg['min_dimensions']) && $ratio !== null) {
            $level = 'stable';
            foreach (['watch', 'elevated', 'critical'] as $l) {
                if ($ratio >= $this->cfg['levels'][$l]) {
                    $level = $l;
                }
            }
        }
        $drivers = array_map(fn ($x) => $x['text'], array_filter($have, fn ($x) => $x['score'] > 0));

        return [
            'mode' => $mode, 'name' => $def['name'], 'level' => $level, 'score' => $score, 'max' => $max, 'ratio' => $ratio !== null ? round($ratio, 3) : null,
            'dimensions' => array_values($dims), 'missing' => count($dims) - count($have), 'impact' => $impact, 'urgency' => $this->cfg['urgency'][$level][$impact],
            'headline' => $level === 'unclear'
                ? ($def['dimensions'] === [] ? 'Datenlücke: '.$def['gap'] : 'Zu wenig Daten für eine verlässliche Bewertung.')
                : ($drivers ? implode(' · ', $drivers) : 'Keine Auffälligkeit in den verfügbaren Messwerten.'),
            'methodology' => $this->cfg['version'],
        ];
    }

    /**
     * Lage einer Strecke („Meine Routen“): die schlechteste Stufe aus der Lage des Verkehrsträgers und dem Status der gewählten Knoten.
     * Knoten ohne Daten zählen nie als „ok“, sie werden als Lücke genannt; haben weder der Verkehrsträger noch ein Knoten Daten, ist die Lage „Unklar“.
     *
     * @param  array{level:string,headline:string}  $mode  Ergebnis von assess() des Verkehrsträgers
     * @param  list<array{name:string,status:string,text:string}>  $nodes
     * @return array{level:string,urgency:string,reasons:list<string>,gaps:list<string>,impact:string}
     */
    public function route(array $mode, array $nodes, string $impact = 'mid'): array
    {
        $rank = ['stable' => 0, 'watch' => 1, 'elevated' => 2, 'critical' => 3];
        $nodeRank = ['ok' => 0, 'watch' => 1, 'high' => 2, 'crit' => 3];
        $levels = [];
        $reasons = [];
        $gaps = [];
        if ($mode['level'] !== 'unclear') {
            $levels[] = $rank[$mode['level']];
            $mode['level'] !== 'stable' && $reasons[] = $mode['name'].': '.$mode['headline'];
        }
        $real = $mode['level'] !== 'unclear';   // gibt es Messwerte zum Verkehrsträger oder zu einem echten Knoten (nicht nur Länder)?
        foreach ($nodes as $n) {
            if ($n['status'] === 'gap') {
                $gaps[] = $n['name'];

                continue;
            }
            empty($n['country']) && $real = true;
            $levels[] = $nodeRank[$n['status']];
            $n['status'] !== 'ok' && $reasons[] = $n['name'].': '.$n['text'];
        }
        $level = $levels === [] ? 'unclear' : (array_search(max($levels), $rank, true));
        // Stützen nur Länder die Strecke (Verkehrsträger „Unklar“, keine echten Knoten), ist „unauffällig“ keine Entwarnung für die Strecke.
        if (! $real && $level === 'stable') {
            $level = 'unclear';
        }

        return ['level' => $level, 'urgency' => $this->cfg['urgency'][$level][$impact], 'reasons' => $reasons, 'gaps' => $gaps, 'impact' => $impact];
    }

    private function dimSperren(array $in): array
    {
        if (($in['closures'] ?? null) === null) {
            return $this->gap('Streckensperrungen der Autobahn GmbH nicht abrufbar');
        }
        $n = (int) $in['closures'];

        return $this->ok($this->step($n, $this->cfg['strasse']['sperren']), $n === 0 ? 'Keine Streckensperrung auf den beobachteten Autobahnen' : $n.' Streckensperrung'.($n === 1 ? '' : 'en').' auf den beobachteten Autobahnen (Deutschland)');
    }

    private function dimStau(array $in): array
    {
        if (($in['warnings'] ?? null) === null) {
            return $this->gap('Verkehrsmeldungen der Autobahn GmbH nicht abrufbar');
        }
        $n = (int) $in['warnings'];

        return $this->ok($this->step($n, $this->cfg['strasse']['stau']), $n.' aktuelle Verkehrsmeldung'.($n === 1 ? '' : 'en').' (Stau, Unfall, angespannte Lage)');
    }

    private function dimKosten(array $in): array
    {
        $steps = $this->cfg[($in['_mode'] ?? 'strasse') === 'binnen' ? 'binnen' : 'strasse']['diesel_week_pct'];
        if (($in['diesel_week_pct'] ?? null) === null) {
            return $this->gap('Dieselpreis für diesen Markt nicht verfügbar');
        }
        $v = (float) $in['diesel_week_pct'];

        return $this->ok($this->step($v, $steps), 'Diesel '.$this->pct($v).' zur Vorwoche');
    }

    private function dimBunker(array $in): array
    {
        if (($in['brent_30d_pct'] ?? null) === null) {
            return $this->gap('Rohölpreis (Brent) nicht verfügbar');
        }
        $v = (float) $in['brent_30d_pct'];

        return $this->ok($this->step($v, $this->cfg['see']['brent_30d_pct']), 'Rohöl Brent '.$this->pct($v).' gegenüber vor 30 Tagen (Schiffstreibstoff folgt dem Rohöl)');
    }

    private function dimWetter(array $in): array
    {
        $sev = $in['alarm_severity'] ?? null;
        $dwd = $in['dwd'] ?? null;
        if ($sev === null && $dwd === null) {
            return $this->gap('amtliche Wetterwarnungen nicht verfügbar');
        }
        $pts = 0;
        $parts = [];
        if ($sev !== null) {
            $s = (int) $sev;
            $pts = $this->step($s, $this->cfg['strasse']['wetter']);
            $parts[] = match (true) {
                $s >= 3 => 'Rote Wetterwarnung (extrem) im Markt', $s === 2 => 'Orange Wetterwarnung (schwer) im Markt', $s === 1 => 'Gelbe Wetterwarnung im Markt (zählt nicht)', default => 'Keine Wetterwarnung im Markt',
            };
        }
        if ($dwd !== null) {
            $n = (int) $dwd['unwetter'] + 2 * (int) $dwd['extreme'];   // eine extreme Warnung (Stufe 4) allein genügt für 2 Punkte
            $pts = max($pts, $this->step($n, $this->cfg['strasse']['wetter_dwd']));
            $parts[] = $dwd['unwetter'] > 0
                ? 'Deutschland: Unwetterwarnung in '.$dwd['unwetter'].' Bundesland'.($dwd['unwetter'] === 1 ? '' : 'ländern').(($dwd['extreme'] ?? 0) > 0 ? ' (davon '.$dwd['extreme'].' extrem)' : '').': '.implode(', ', array_slice($dwd['names'], 0, 4))
                : 'Deutschland: keine Unwetterwarnung';
        }

        return $this->ok($pts, implode('; ', $parts));
    }

    private function dimHaefen(array $in): array
    {
        if (($in['ports_total'] ?? 0) < 1 || ($in['ports_flagged'] ?? null) === null) {
            return $this->gap('keine Hafendaten (IMF PortWatch) abrufbar');
        }
        $n = (int) $in['ports_flagged'];

        return $this->ok($this->step($n, $this->cfg['see']['ports_flagged']), $n === 0 ? 'Schiffsanläufe in allen '.$in['ports_total'].' beobachteten Häfen wie üblich'
            : $n.' von '.$in['ports_total'].' beobachteten Häfen mit auffälligem Rückgang der Anläufe'.(! empty($in['ports_names']) ? ' ('.implode(', ', $in['ports_names']).')' : ''));
    }

    private function dimEngstellen(array $in): array
    {
        if (($in['chokepoints_flagged'] ?? null) === null) {
            return $this->gap('keine Daten zu Seewege-Engstellen (IMF PortWatch) abrufbar');
        }
        $names = (array) $in['chokepoints_flagged'];

        return $this->ok($this->step(count($names), $this->cfg['see']['chokepoints_flagged']), $names === [] ? 'Verkehr an den beobachteten Engstellen wie üblich' : 'Auffälliger Schiffsverkehr: '.implode(', ', $names));
    }

    private function dimHubs(array $in): array
    {
        if (($in['airports_total'] ?? 0) < $this->cfg['luft']['min_airports']) {
            return $this->gap('zu wenige Flughäfen mit aktueller Wettermeldung (NOAA) – nötig sind '.$this->cfg['luft']['min_airports']);
        }
        $n = (int) $in['airports_restricted'];

        return $this->ok($this->step($n, $this->cfg['luft']['hubs_restricted']), $n === 0 ? 'Normaler Flugbetrieb an allen '.$in['airports_total'].' beobachteten Frachtdrehkreuzen'
            : $n.' von '.$in['airports_total'].' Frachtdrehkreuzen mit beschränktem Betrieb (Instrumentenflugwetter, Gewitter oder starke Böen)'.(! empty($in['airports_names']) ? ': '.implode(', ', $in['airports_names']) : ''));
    }

    private function dimRhein(array $in): array
    {
        $r = $in['rhein'] ?? null;
        if (! is_array($r)) {
            return $this->gap('keine bewerteten Rhein-Pegel (PEGELONLINE) abrufbar');
        }
        if (! empty($r['high'])) {
            return $this->ok($this->cfg['binnen']['high_points'], 'Hochwasser am Rhein (Schifffahrt eingeschränkt oder gesperrt)');
        }
        $ratio = (float) $r['ratio'];
        $pts = 0;
        foreach ($this->cfg['binnen']['rhein_ratio'] as [$limit, $p]) {
            if ($ratio < $limit) {
                $pts = max($pts, $p);
            }
        }

        return $this->ok($pts, $pts > 0 ? 'Niedrigwasser am Rhein: '.$r['station'].' bei '.number_format($ratio * 100, 0, ',', '.').' % des gleichwertigen Wasserstands' : 'Rhein-Pegel über dem gleichwertigen Wasserstand (schlechtester: '.$r['station'].', '.number_format($ratio * 100, 0, ',', '.').' %)');
    }

    private function dimDonau(array $in): array
    {
        $d = $in['donau'] ?? null;
        if (! is_array($d) || ($d['total'] ?? 0) < 1) {
            return $this->gap('keine bewerteten Donau-Pegel (PEGELONLINE) abrufbar');
        }
        if (! empty($d['high'])) {
            return $this->ok($this->cfg['binnen']['high_points'], 'Hochwasser an der Donau (Schifffahrt eingeschränkt oder gesperrt)');
        }
        $share = $d['low'] / $d['total'];

        return $this->ok($this->step($share, $this->cfg['binnen']['donau_low_share']), $d['low'].' von '.$d['total'].' bewerteten Donau-Pegeln unter mittlerem Niedrigwasser');
    }

    /** @param list<array{0:float|int,1:int}> $steps [Schwelle, Punkte] */
    private function step(float $value, array $steps): int
    {
        usort($steps, fn ($a, $b) => $b[0] <=> $a[0]);
        foreach ($steps as [$threshold, $points]) {
            if ($value >= $threshold) {
                return $points;
            }
        }

        return 0;
    }

    private function ok(int $score, string $text): array
    {
        return ['score' => $score, 'text' => $text];
    }

    private function gap(string $why): array
    {
        return ['score' => null, 'text' => 'Datenlücke: '.$why];
    }

    private function pct(float $v): string
    {
        return ($v > 0 ? '+' : '').number_format($v, 1, ',', '.').' %';
    }
}
