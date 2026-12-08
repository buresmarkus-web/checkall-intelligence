<?php

namespace App\Modules\CommodityRadar\Risk;

/**
 * CommodityRadar Risk Engine: reine Funktion (kein Datenbank-/Netzzugriff). Gleiche Eingabe + gleiche Konfiguration = gleiches Ergebnis.
 *
 * Eingabe je Rohstoff (fehlende Werte = null = Datenlücke):
 *  months      Anzahl gespeicherter Monatsveränderungen
 *  m1_pct      Veränderung zum Vormonat in %
 *  m3_pct      Veränderung zu 3 Monaten in %
 *  sigma_all   übliche Monatsschwankung (Standardabweichung der Monatsveränderungen, in %), gesamte gespeicherte Zeit
 *  sigma_recent  dieselbe für die letzten 12 Monate
 *  fx_loss_pct Wertverlust der eigenen Währung gegenüber dem US-Dollar in 3 Monaten in % (negativ = Währung hat gewonnen); null = Kurs fehlt
 *
 * Herkunft ($origin, getrennt von der Lage): ['months' => int, 'hhi' => float, 'top_share' => float, 'top' => ['DE' => 0.92, …]] oder ['gap' => 'Grund'] oder null (= keine Angabe).
 */
class CommodityEngine
{
    public function __construct(private array $cfg) {}

    /** @param string $impact high|mid|low (Wichtigkeit) */
    public function assess(array $in, string $impact = 'mid', ?array $origin = null): array
    {
        $dims = [
            'price' => $this->price($in),
            'volatility' => $this->volatility($in),
            'currency' => $this->currency($in),
            'events' => $this->events($in['events'] ?? null),
        ];
        foreach ($dims as $k => &$d) {
            $d += ['key' => $k, 'label' => $this->cfg['dimensions'][$k]['label'], 'max' => $this->cfg['dimensions'][$k]['max']];
        }
        unset($d);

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
        $drivers = array_map(fn ($x) => $x['text'], array_filter($have, fn ($x) => $x['score'] > 0));

        return [
            'level' => $level, 'score' => $score, 'max' => $max, 'ratio' => $ratio !== null ? round($ratio, 3) : null,
            'dimensions' => array_values($dims), 'missing' => count($dims) - count($have),
            'impact' => $impact, 'urgency' => $this->urgency($level, $impact),
            'headline' => $level === 'unclear' ? 'Zu wenig Daten für eine verlässliche Bewertung.' : ($drivers ? implode(' · ', $drivers) : 'Keine Auffälligkeit in den verfügbaren Messwerten.'),
            'opportunity' => $this->opportunity($in), 'vulnerability' => $this->vulnerability($origin), 'methodology' => $this->cfg['version'],
        ];
    }

    /** Anfälligkeit durch Konzentration der Lieferländer: high | mid | low, oder level null bei Datenlücke. @return array{level:?string,label:string,text:string,hhi:?float,top_share:?float} */
    public function vulnerability(?array $o): array
    {
        $c = $this->cfg['vulnerability'];
        $gap = fn (string $why) => ['level' => null, 'label' => 'Datenlücke', 'text' => 'Datenlücke: '.$why, 'hhi' => null, 'top_share' => null];
        if ($o === null) {
            return $gap('Herkunft nicht abgerufen');
        }
        if (isset($o['gap'])) {
            return $gap($o['gap']);
        }
        if (($o['months'] ?? 0) < $c['min_months']) {
            return $gap('zu wenige Monate mit Importen gemeldet ('.(int) ($o['months'] ?? 0).', nötig sind '.$c['min_months'].')');
        }
        $hhi = (float) $o['hhi'];
        $top = (float) $o['top_share'];
        $level = ($hhi >= $c['hhi_high'] || $top >= $c['top_share_high']) ? 'high' : ($hhi >= $c['hhi_mid'] ? 'mid' : 'low');
        if ($level === 'low' && ($o['eu_share'] ?? 0) >= $c['eu_share_unreliable']) {
            // Überwiegend Handel innerhalb der EU: der Ursprung ist nicht erkennbar – „niedrig“ wäre eine unbelegte Entwarnung.
            return ['level' => null, 'label' => 'nicht aussagekräftig', 'hhi' => round($hhi, 3), 'top_share' => round($top, 3),
                'text' => 'Datenlücke: Die Importe kommen zu '.$this->num(($o['eu_share']) * 100, 0).' % aus EU-Ländern (Handel innerhalb der EU); das Ursprungsland ist daher nicht erkennbar'];
        }
        $label = ['high' => 'hoch', 'mid' => 'mittel', 'low' => 'niedrig'][$level];
        $first = array_key_first($o['top']);

        return ['level' => $level, 'label' => $label, 'hhi' => round($hhi, 3), 'top_share' => round($top, 3),
            'text' => 'Abhängigkeit '.$label.': größtes Lieferland '.$first.' mit '.$this->num($top * 100).' % der Importe (Konzentration '.$this->num($hhi, 2).')'];
    }

    public function urgency(string $level, string $impact): string
    {
        return $this->cfg['urgency'][$level][$impact];
    }

    /** Wichtigkeit aus dem Kostenanteil des Kunden in % (null = keine Angabe → Standard). */
    public function impactFromShare(?float $sharePct): string
    {
        if ($sharePct === null) {
            return $this->cfg['impact']['default'];
        }

        return $sharePct >= $this->cfg['impact']['high_from_pct'] ? 'high' : ($sharePct >= $this->cfg['impact']['mid_from_pct'] ? 'mid' : 'low');
    }

    private function price(array $in): array
    {
        $c = $this->cfg['price'];
        if (($in['months'] ?? 0) < $c['min_history_months'] || ($in['sigma_all'] ?? null) === null || $in['sigma_all'] <= 0) {
            return $this->gap('zu wenig Verlauf für den Vergleich mit der üblichen Schwankung');
        }
        if (($in['m1_pct'] ?? null) === null) {
            return $this->gap('Vormonat fehlt');
        }
        $s = $in['sigma_all'];
        $z1 = $in['m1_pct'] / $s;
        $p = $this->step($z1, $c['z_1m']);
        $text = 'Monat '.$this->pct($in['m1_pct']).' (üblich ±'.$this->num($s).' %)';
        if (($in['m3_pct'] ?? null) !== null) {
            $z3 = $in['m3_pct'] / ($s * sqrt(3));
            $p += $this->step($z3, $c['z_3m']);
            $text .= ', 3 Monate '.$this->pct($in['m3_pct']);
        }

        return $this->ok(min(4, $p), $text);
    }

    private function volatility(array $in): array
    {
        $c = $this->cfg['volatility'];
        if (($in['sigma_recent'] ?? null) === null || ($in['sigma_all'] ?? 0) <= 0) {
            return $this->gap('zu wenig Verlauf für die Schwankung');
        }
        $ratio = $in['sigma_recent'] / $in['sigma_all'];

        return $this->ok($this->step($ratio, $c['ratio']), 'Schwankung der letzten '.$c['window_months'].' Monate: '.$this->num($ratio).'-fache der üblichen');
    }

    /**
     * Eingabe: ['gap' => Grund] | ['chokepoints' => [auffällige relevante Engstellen], 'enso' => ['phase','level','sensitive'=>bool,'label'] | null, 'sources' => ['chokepoints'=>bool,'enso'=>bool]]
     */
    private function events(?array $e): array
    {
        if ($e === null) {
            return $this->gap('Ereignisse und Wetter nicht abgerufen');
        }
        if (isset($e['gap'])) {
            return $this->gap($e['gap']);
        }
        $c = $this->cfg['events'];
        $pts = 0;
        $texts = [];
        $flagged = $e['chokepoints'] ?? [];
        if ($flagged) {
            $pts += $this->step(count($flagged), $c['chokepoint_points']);
            $texts[] = 'Auffälliger Schiffsverkehr: '.implode(', ', $flagged);
        }
        $enso = $e['enso'] ?? null;
        if ($enso && ($enso['sensitive'] ?? false)) {
            $pts += $c['enso_points'][$enso['level']] ?? 0;
            $texts[] = ucfirst($enso['level']).'er '.$enso['phase'].' – dieser Rohstoff gilt als klimaempfindlich (allgemeine Einschätzung, keine Prognose)';
        }

        return $this->ok(min($pts, $this->cfg['dimensions']['events']['max']), $texts ? implode('; ', $texts) : 'Keine Auffälligkeit bei Seewegen und Klima');
    }

    private function currency(array $in): array
    {
        if (($in['fx_loss_pct'] ?? null) === null) {
            return $this->gap('Wechselkurs fehlt');
        }
        $loss = $in['fx_loss_pct'];

        return $this->ok($this->step($loss, $this->cfg['currency']['loss_pct']), $loss > 0
            ? 'Ihre Währung hat gegenüber dem US-Dollar in '.$this->cfg['currency']['months'].' Monaten '.$this->num($loss).' % verloren'
            : 'Ihre Währung hat gegenüber dem US-Dollar in '.$this->cfg['currency']['months'].' Monaten '.$this->num(abs($loss)).' % '.($loss < 0 ? 'gewonnen' : '(unverändert)'));
    }

    private function opportunity(array $in): ?string
    {
        $o = $this->cfg['opportunity'];
        $s = $in['sigma_all'] ?? null;
        if ($s === null || $s <= 0 || ($in['months'] ?? 0) < $this->cfg['price']['min_history_months']) {
            return null;
        }
        if (($in['m1_pct'] ?? null) !== null && $in['m1_pct'] / $s <= $o['z_1m']) {
            return 'Preis zum Vormonat '.$this->pct($in['m1_pct']).' – ungewöhnlich stark gefallen';
        }
        if (($in['m3_pct'] ?? null) !== null && $in['m3_pct'] / ($s * sqrt(3)) <= $o['z_3m']) {
            return 'Preis zu 3 Monaten '.$this->pct($in['m3_pct']).' – ungewöhnlich stark gefallen';
        }

        return null;
    }

    /** Höchste passende Stufe. $steps: [[Schwelle, Punkte], …] (Kommazahlen) oder [Schwelle => Punkte] (ganze Zahlen). */
    private function step(float $value, array $steps): int
    {
        $pairs = [];
        foreach ($steps as $k => $v) {
            $pairs[] = is_array($v) ? $v : [$k, $v];
        }
        usort($pairs, fn ($a, $b) => $b[0] <=> $a[0]);
        foreach ($pairs as [$threshold, $points]) {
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
        return ($v > 0 ? '+' : '').$this->num($v).' %';
    }

    private function num(float $v, int $d = 1): string
    {
        return number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
    }
}
