<?php

namespace App\Modules\SupplierRadar\Risk;

/**
 * SupplierRadar Risk Engine: reine Funktion (kein Datenbank-/Netzzugriff). Bewertet den ORT/das LAND eines Lieferanten, nicht die Firma.
 *
 * Eingabe (fehlende Werte = null = Datenlücke):
 *  gdacs:      ['level' => 0|2|3 (0 = kein laufendes Ereignis, 2 = Orange, 3 = Rot), 'events' => list<string>] | null
 *  meteoalarm: höchste amtliche Warnstufe 0–3 im Land | null (Land ohne Feed oder nicht abgerufen)
 *  quake:      ['mag' => float (stärkstes Erdbeben der letzten 7 Tage, 0 = keines ab M4,5), 'place' => ?string] | null (Quelle nicht abrufbar – dann zählt nur GDACS)
 *  travel:     0–3 (Reisehinweis des Auswärtigen Amts: 3 Reisewarnung, 2 Teil-/situationsbedingte Warnung, 1 teilweise situationsbedingt, 0 keine) | null
 *  pv:         ['value' => float, 'year' => int] | null (Weltbank, politische Stabilität −2,5 … +2,5)
 *  governance: ['rule_of_law' => float, 'corruption_control' => float, 'year' => int] | null (Weltbank)
 *  sanctions:  ['regime' => bool, 'entries' => int] | null
 */
class SupplierEngine
{
    public function __construct(private array $cfg) {}

    public function assess(array $in, string $impact = 'mid', bool $replacement = false, ?int $sharePct = null, ?int $stockDays = null): array
    {
        $dims = [];
        foreach (array_keys($this->cfg['dimensions']) as $d) {
            $dims[$d] = $this->{'dim'.ucfirst($d)}($in) + ['key' => $d, 'label' => $this->cfg['dimensions'][$d]['label'], 'max' => $this->cfg['dimensions'][$d]['max']];
        }
        $have = array_filter($dims, fn ($x) => $x['score'] !== null);
        $max = array_sum(array_column($have, 'max'));
        $score = array_sum(array_column($have, 'score'));
        $ratio = $max > 0 ? $score / $max : null;
        $level = 'unclear';
        if (count($have) >= $this->cfg['min_dimensions'] && $ratio !== null) {
            $level = 'stable';
            foreach (['watch', 'elevated', 'critical'] as $l) {
                if ($ratio >= $this->cfg['levels'][$l]) {
                    $level = $l;
                }
            }
        }
        // Optionale Angaben des Nutzers; jede Wirkung steht sichtbar in „adjustments“.
        $adjust = [];
        if ($sharePct !== null && $sharePct >= $this->cfg['share_high'] && $impact !== 'high') {
            $impact = $impact === 'low' ? 'mid' : 'high';
            $adjust[] = 'Einkaufsanteil '.$sharePct.' %: Wichtigkeit eine Stufe höher';
        }
        $urgency = $this->cfg['urgency'][$level][$impact];
        $stockOk = $stockDays !== null && $stockDays >= $this->cfg['stock_ok_days'];
        $stockLow = $stockDays !== null && $stockDays < $this->cfg['stock_low_days'];
        $buffer = $replacement || $stockOk;
        $lowered = $buffer && $this->cfg['urgency_down'][$urgency] !== $urgency;
        $lowered && $urgency = $this->cfg['urgency_down'][$urgency];
        if ($lowered) {
            $adjust[] = $replacement && $stockOk ? 'Ersatz vorhanden und Lagerreichweite '.$stockDays.' Tage: Dringlichkeit eine Stufe niedriger' : ($replacement ? 'Ersatz vorhanden: Dringlichkeit eine Stufe niedriger' : 'Lagerreichweite '.$stockDays.' Tage: Dringlichkeit eine Stufe niedriger');
        }
        if ($stockLow && isset($this->cfg['urgency_up'][$urgency])) {
            $urgency = $this->cfg['urgency_up'][$urgency];
            $adjust[] = 'Lagerreichweite nur '.$stockDays.' '.($stockDays === 1 ? 'Tag' : 'Tage').': Dringlichkeit eine Stufe höher';
        }
        $drivers = array_map(fn ($x) => $x['text'], array_filter($have, fn ($x) => $x['score'] > 0));

        return [
            'level' => $level, 'score' => $score, 'max' => $max, 'ratio' => $ratio !== null ? round($ratio, 3) : null, 'dimensions' => array_values($dims),
            'missing' => count($dims) - count($have), 'impact' => $impact, 'urgency' => $urgency, 'replacement_lowered' => $lowered && $replacement, 'adjustments' => $adjust,
            'reasons' => array_values($drivers), 'gaps' => array_values(array_map(fn ($x) => $x['label'].' – '.preg_replace('/^Datenlücke: /', '', $x['text']), array_filter($dims, fn ($x) => $x['score'] === null))),
            'headline' => $level === 'unclear' ? 'Zu wenig Daten für eine verlässliche Bewertung.' : ($drivers ? implode(' · ', $drivers) : 'Keine Auffälligkeit in den verfügbaren Daten.'),
            'methodology' => $this->cfg['version'],
        ];
    }

    private function dimNatur(array $in): array
    {
        $g = $in['gdacs'] ?? null;
        $q = $in['quake'] ?? null;
        if ($g === null && $q === null) {
            return $this->gap('Naturereignisse (GDACS, Erdbeben) nicht abrufbar');
        }
        $m = $in['meteoalarm'] ?? null;
        $qp = 0;
        foreach ($q ? $this->cfg['natur']['quake'] : [] as [$limit, $points]) {
            if ($q['mag'] >= $limit) {
                $qp = max($qp, $points);
            }
        }
        $gp = $g === null ? 0 : ($g['level'] === 3 ? $this->cfg['natur']['gdacs']['red'] : ($g['level'] === 2 ? $this->cfg['natur']['gdacs']['orange'] : 0));
        $pts = max($gp, $m !== null ? ($this->cfg['natur']['meteoalarm'][$m] ?? 0) : 0, $qp);
        $parts = [];
        if ($g !== null) {
            $parts[] = $g['level'] > 0 ? 'Laufendes Naturereignis (Alarmstufe '.($g['level'] === 3 ? 'Rot' : 'Orange').')'.($g['events'] ? ': '.implode(', ', array_slice($g['events'], 0, 2)) : '') : 'Kein laufendes Naturereignis mit Alarmstufe Orange oder Rot';
        } else {
            $parts[] = 'Laufende Naturereignisse (GDACS): Datenlücke';
        }
        $q && $q['mag'] > 0 && $parts[] = 'stärkstes Erdbeben der letzten 7 Tage: Stärke '.number_format($q['mag'], 1, ',', '.').($q['place'] ? ' ('.$q['place'].')' : '');
        $parts[] = $m === null ? 'Wetterwarnungen: Land nicht abgedeckt' : ($m >= 2 ? 'amtliche Wetterwarnung Stufe '.$m : 'keine erhebliche Wetterwarnung');

        return $this->ok($pts, implode('; ', $parts));
    }

    private function dimSicherheit(array $in): array
    {
        $t = $in['travel'] ?? null;
        if ($t === null) {
            return $this->gap('Reisehinweis des Auswärtigen Amts nicht abrufbar');
        }

        return $this->ok((int) $t, [3 => 'Reisewarnung des Auswärtigen Amts', 2 => 'Teilreisewarnung oder situationsbedingte Warnung des Auswärtigen Amts', 1 => 'Teilweise situationsbedingte Warnung des Auswärtigen Amts', 0 => 'Keine Reisewarnung des Auswärtigen Amts'][(int) $t]);
    }

    private function dimStabilitaet(array $in): array
    {
        $p = $in['pv'] ?? null;
        if ($p === null) {
            return $this->gap('Kein Wert der Weltbank für dieses Land');
        }
        $pts = 0;
        foreach ($this->cfg['stabilitaet'] as [$limit, $points]) {
            if ($p['value'] <= $limit) {
                $pts = max($pts, $points);
            }
        }

        return $this->ok($pts, 'Politische Stabilität '.number_format($p['value'], 2, ',', '.').' (Skala −2,5 bis +2,5, Weltbank, Stand '.$p['year'].')');
    }

    private function dimRechtsstaat(array $in): array
    {
        $g = $in['governance'] ?? null;
        if ($g === null) {
            return $this->gap('Kein Wert der Weltbank für Rechtsstaat und Korruption');
        }
        $avg = ($g['rule_of_law'] + $g['corruption_control']) / 2;
        $pts = 0;
        foreach ($this->cfg['rechtsstaat'] as [$limit, $points]) {
            if ($avg <= $limit) {
                $pts = max($pts, $points);
            }
        }

        return $this->ok($pts, sprintf('Rechtsstaat %s, Korruptionskontrolle %s (Skala −2,5 bis +2,5, Weltbank, Stand %d)', number_format($g['rule_of_law'], 2, ',', '.'), number_format($g['corruption_control'], 2, ',', '.'), $g['year']));
    }

    private function dimSanktionen(array $in): array
    {
        $s = $in['sanctions'] ?? null;
        if ($s === null) {
            return $this->gap('EU-Sanktionsliste nicht abrufbar');
        }

        return $s['regime']
            ? $this->ok($this->cfg['sanktionen']['regime'], 'Gegen das Land besteht ein EU-Sanktionsprogramm ('.number_format($s['entries'], 0, ',', '.').' Einträge) – Hinweis, kein Compliance-Screening')
            : $this->ok(0, 'Kein EU-Sanktionsprogramm gegen das Land (Länderebene, kein Compliance-Screening)');
    }

    private function ok(int $score, string $text): array
    {
        return ['score' => $score, 'text' => $text];
    }

    private function gap(string $why): array
    {
        return ['score' => null, 'text' => 'Datenlücke: '.$why];
    }
}
