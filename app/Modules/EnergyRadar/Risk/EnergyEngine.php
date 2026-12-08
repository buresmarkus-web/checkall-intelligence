<?php

namespace App\Modules\EnergyRadar\Risk;

/**
 * EnergyRadar Risk Engine: reine Funktion. Gleiche Eingabe + gleiche Konfiguration = gleiches Ergebnis; kein Datenbank-/Netzzugriff.
 *
 * Eingabe je Energieträger (fehlende Werte = null = Datenlücke):
 *  strom: week_pct, peak_ratio, import_share_pct, outlook (coverage_pct, ref_pct, lowest_pct, hours | null)
 *  gas:   month_pct, year_pct, chokepoints (Liste markierter Seewege | null)
 *  oel:   brent_30d_pct, diesel_week_pct, chokepoints
 */
class EnergyEngine
{
    public function __construct(private array $cfg) {}

    public function assess(string $carrier, array $in, string $market): array
    {
        $def = $this->cfg['carriers'][$carrier];
        $dims = [];
        foreach ($def['dimensions'] as $d) {
            $dims[$d] = $this->{'dim'.ucfirst($d)}($carrier, $in);
            $dims[$d] += ['key' => $d, 'label' => $this->cfg['dimensions'][$d]['label'], 'max' => $this->cfg['dimensions'][$d]['max']];
        }

        $have = array_filter($dims, fn ($x) => $x['score'] !== null);
        $max = array_sum(array_column($have, 'max'));
        $score = array_sum(array_column($have, 'score'));
        $ratio = $max > 0 ? $score / $max : null;
        $missing = count($dims) - count($have);

        $level = 'unclear';
        if (count($have) >= $this->cfg['min_dimensions'] && $ratio !== null) {
            $level = 'stable';
            foreach (['watch', 'elevated', 'critical'] as $l) {
                if ($ratio >= $this->cfg['levels'][$l]) {
                    $level = $l;
                }
            }
        }
        $impact = $this->cfg['impact'][$market][$carrier] ?? 'mid';
        $drivers = array_map(fn ($x) => $x['text'], array_filter($have, fn ($x) => $x['score'] > 0));

        return [
            'carrier' => $carrier, 'name' => $def['name'], 'level' => $level, 'score' => $score, 'max' => $max,
            'ratio' => $ratio !== null ? round($ratio, 3) : null, 'dimensions' => array_values($dims), 'missing' => $missing,
            'impact' => $impact, 'urgency' => $this->cfg['urgency'][$level][$impact],
            'headline' => $level === 'unclear'
                ? 'Zu wenig Daten für eine verlässliche Bewertung.'
                : ($drivers ? implode(' · ', $drivers) : 'Keine Auffälligkeit in den verfügbaren Messwerten.'),
            'methodology' => $this->cfg['version'],
            'opportunities' => $this->opportunities($carrier, $in),
        ];
    }

    /**
     * Anfälligkeit durch Importabhängigkeit: high | mid | low, oder level null bei Datenlücke. Reine Funktion.
     *
     * @param  ?array{pct:?float,year:?string,gap:?string}  $dep  null = nicht abgerufen
     * @return array{level:?string,label:string,text:string,pct:?float,year:?string}
     */
    public function vulnerability(string $carrier, ?array $dep): array
    {
        $gap = fn (string $why) => ['level' => null, 'label' => 'Datenlücke', 'text' => 'Datenlücke: '.$why, 'pct' => null, 'year' => null];
        if ($carrier === 'strom') {
            return $gap('für Strom gibt es keinen Jahreswert zur Importabhängigkeit; der aktuelle Netto-Import steht in der Lage unter „Versorgung“');
        }
        if ($dep === null) {
            return $gap('Importabhängigkeit nicht abgerufen');
        }
        if (isset($dep['gap'])) {
            return $gap($dep['gap']);
        }
        $v = $this->cfg['vulnerability'];
        $pct = (float) $dep['pct'];
        $level = $pct >= $v['high_pct'] ? 'high' : ($pct >= $v['mid_pct'] ? 'mid' : 'low');
        $word = ['high' => 'hoch', 'mid' => 'mittel', 'low' => 'niedrig'][$level];

        return ['level' => $level, 'label' => ucfirst($word), 'pct' => round($pct, 1), 'year' => $dep['year'] ?? null,
            'text' => 'Importabhängigkeit '.number_format(min($pct, 100), 0, ',', '.').' %'.($pct > 100 ? ' (gemeldet '.number_format($pct, 0, ',', '.').' %, u. a. wegen Lagerabbau)' : '').' ('.($dep['year'] ?? '–').') – '.$word];
    }

    private function dimPrice(string $carrier, array $in): array
    {
        $p = $this->cfg['price'];
        if ($carrier === 'strom') {
            if (($in['week_pct'] ?? null) === null) {
                return $this->gap('Preis oder 7-Tage-Schnitt fehlt');
            }
            $pts = $this->step($in['week_pct'], $p['strom_vs_week']);
            $peak = ($in['peak_ratio'] ?? null) !== null && $in['peak_ratio'] >= $p['strom_peak_ratio']['min'];
            $pts = min(4, $pts + ($peak ? $p['strom_peak_ratio']['points'] : 0));

            return $this->ok($pts, 'Tagesschnitt '.$this->pct($in['week_pct']).' gegenüber dem 7-Tage-Schnitt'.($peak ? '; Preisspitze mehr als das '.$this->num($p['strom_peak_ratio']['min']).'-Fache' : ''));
        }
        if ($carrier === 'gas') {
            if (($in['month_pct'] ?? null) === null) {
                return $this->gap('Gaspreis oder Vormonat fehlt');
            }
            $pts = $this->step($in['month_pct'], $p['gas_vs_month']);
            $yoy = ($in['year_pct'] ?? null) !== null ? $this->step($in['year_pct'], $p['gas_vs_year'], cap: 1) : 0;

            return $this->ok(min(4, $pts + $yoy), 'Gaspreis '.$this->pct($in['month_pct']).' zum Vormonat'.(($in['year_pct'] ?? null) !== null ? ', '.$this->pct($in['year_pct']).' zum Vorjahr' : ''));
        }
        if (($in['brent_30d_pct'] ?? null) === null) {
            return $this->gap('Brent-Preis oder 30-Tage-Vergleich fehlt');
        }
        $pts = $this->step($in['brent_30d_pct'], $p['brent_vs_30d']);
        $d = ($in['diesel_week_pct'] ?? null) !== null ? $this->step($in['diesel_week_pct'], $p['diesel_vs_week']) : 0;

        return $this->ok(min(4, $pts + $d), 'Brent '.$this->pct($in['brent_30d_pct']).' zu vor 30 Tagen'.(($in['diesel_week_pct'] ?? null) !== null ? ', Diesel '.$this->pct($in['diesel_week_pct']).' zur Vorwoche' : ', Diesel ohne Wochenvergleich'));
    }

    private function dimSupply(string $carrier, array $in): array
    {
        if ($carrier === 'gas') {
            return $this->gap('Gasspeicher-Füllstand ist noch nicht angebunden');
        }
        if (($in['import_share_pct'] ?? null) === null) {
            return $this->gap('Austausch mit dem Ausland nicht gemeldet');
        }
        $net = $in['import_share_pct'];

        return $this->ok($this->step($net, $this->cfg['supply']['import_share']), ($net >= 0 ? 'Netto-Import ' : 'Netto-Export ').$this->num(abs($net)).' % der Last');
    }

    private function dimPotential(string $carrier, array $in): array
    {
        $o = $in['outlook'] ?? null;
        if (! is_array($o)) {
            return $this->gap('Wind- und Sonnenprognose liegt für diesen Markt gerade nicht vor');
        }
        $c = $this->cfg['potential'];
        if (($o['hours'] ?? 0) < $c['min_hours']) {
            return $this->gap('Prognosezeitraum zu kurz ('.(int) ($o['hours'] ?? 0).' Stunden, nötig sind '.$c['min_hours'].')');
        }
        if (($o['ref_pct'] ?? null) === null || $o['ref_pct'] <= 0) {
            return $this->gap('Vergleichswert der letzten 7 Tage fehlt');
        }
        // Ist die Abdeckung zu dieser Tageszeit üblicherweise ohnehin kaum vorhanden (z. B. nachts ohne Sonne), ist ein niedriger Wert normal.
        if ($o['ref_pct'] < $c['dark']['below_pct']) {
            return $this->ok(0, 'Wind und Sonne decken in den nächsten '.(int) $o['hours'].' Stunden '.$this->num($o['coverage_pct']).' % des Verbrauchs – zu dieser Tageszeit üblich ('.$this->num($o['ref_pct']).' % in den letzten 7 Tagen)');
        }
        $drop = (1 - $o['coverage_pct'] / $o['ref_pct']) * 100;
        $pts = $this->step($drop, $c['drop_vs_week']);
        $dark = ($o['lowest_pct'] ?? null) !== null && $o['lowest_pct'] < $c['dark']['below_pct'];
        $pts = min(4, $pts + ($dark ? $c['dark']['points'] : 0));

        return $this->ok($pts, 'Wind und Sonne decken in den nächsten '.(int) $o['hours'].' Stunden '.$this->num($o['coverage_pct']).' % des Verbrauchs (letzte 7 Tage zur gleichen Tageszeit: '.$this->num($o['ref_pct']).' %)'.($dark ? '; zeitweise unter '.$this->num($c['dark']['below_pct']).' % (Dunkelflaute)' : ''));
    }

    private function dimEvents(string $carrier, array $in): array
    {
        $flags = $in['chokepoints'] ?? null;
        if ($flags === null) {
            return $this->gap('keine Seewege-Daten');
        }
        $hit = array_values(array_intersect($flags, $this->cfg['events']['chokepoints']));

        return $this->ok(min($this->cfg['events']['cap'], count($hit)), $hit ? 'Auffälliger Seeweg: '.implode(', ', $hit) : 'Wichtige Seewege für Öl und Gas ohne Auffälligkeit');
    }

    private function opportunities(string $carrier, array $in): array
    {
        $o = $this->cfg['opportunity'];
        $out = [];
        $chk = function ($val, $limit, $text) use (&$out) {
            if ($val !== null && $val <= $limit) {
                $out[] = $text($val);
            }
        };
        if ($carrier === 'strom') {
            $chk($in['week_pct'] ?? null, $o['strom_vs_week'], fn ($v) => 'Strom heute '.$this->num(abs($v)).' % unter dem 7-Tage-Schnitt');
        } elseif ($carrier === 'gas') {
            $chk($in['month_pct'] ?? null, $o['gas_vs_month'], fn ($v) => 'Gaspreis '.$this->num(abs($v)).' % unter dem Vormonat');
        } else {
            $chk($in['brent_30d_pct'] ?? null, $o['brent_vs_30d'], fn ($v) => 'Brent '.$this->num(abs($v)).' % unter dem Stand vor 30 Tagen');
            $chk($in['diesel_week_pct'] ?? null, $o['diesel_vs_week'], fn ($v) => 'Diesel '.$this->num(abs($v)).' % unter der Vorwoche');
        }

        return $out;
    }

    private function step(float $value, array $steps, int $cap = 99): int
    {
        krsort($steps);
        foreach ($steps as $threshold => $points) {
            if ($value >= $threshold) {
                return min($cap, $points);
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

    private function num(float $v): string
    {
        return number_format($v, $v == floor($v) ? 0 : 1, ',', '.');
    }
}
