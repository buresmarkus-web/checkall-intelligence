<?php

namespace App\Modules\EconomyRadar\Risk;

/**
 * Reine Funktionen (kein Datenbank-/Netzzugriff) für Zeitreihen aus Monatswerten.
 * Eingabe: Punkte [[„2026-10“, 130.8], …] aufsteigend nach Monat; Lücken in der Reihe sind nicht erlaubt (der Aufrufer entfernt unvollständige Monate).
 */
class SeriesEngine
{
    public function __construct(private array $cfg) {}

    /** Materialpreis (Index): steigende Preise sind das Risiko. */
    public function price(array $points, string $impact = 'mid'): array
    {
        $m = $this->metrics($points);
        if ($m === null) {
            return $this->unclear($points, $impact);
        }
        $c = $this->cfg['price'];
        $z = $m['pct3'] / max($m['sigma3'], $c['sigma_floor']);   // Untergrenze: sehr ruhige Reihen machen kleine Bewegungen nicht zu „Ausreißern“
        $dims = [
            $this->dim('Preisanstieg (3 Monate)', $this->step($z, $c['kurz']['z']), $c['kurz']['max'], sprintf('%s %% in 3 Monaten (%s-fache übliche Schwankung)', $this->f($m['pct3']), number_format(abs($z), 1, ',', '.'))),
            $this->dim('Preisanstieg (Jahr)', $this->step($m['pct12'], $c['jahr']['pct']), $c['jahr']['max'], sprintf('%s %% zum Vorjahr', $this->f($m['pct12']))),
            $this->dim('Tempo (Vormonat)', $this->step($m['pct1'], $c['tempo']['pct']), $c['tempo']['max'], sprintf('%s %% zum Vormonat', $this->f($m['pct1']))),
        ];

        return $this->result($dims, $m, $impact) + ['chance' => $m['pct3'] <= $c['chance_pct3'] ? sprintf('Preis fällt: %s %% in 3 Monaten – mögliche Einkaufschance', $this->f($m['pct3'])) : null];
    }

    /** Konjunktursignal: fallende Werte sind das Abschwung-Signal. $kind: index | balance. */
    public function activity(array $points, string $kind): array
    {
        $m = $this->metrics($points);
        if ($m === null) {
            return $this->unclear($points, 'mid');
        }
        $c = $this->cfg['activity'][$kind];
        if ($kind === 'index') {
            [$d3, $d12, $u3] = [$m['pct3'], $m['pct12'], $m['pct3']];
            $dims = [
                $this->dim('Richtung (3 Monate)', $this->stepDown($d3, $c['richtung']['pct3']), $c['richtung']['max'], sprintf('%s %% in 3 Monaten', $this->f($d3))),
                $this->dim('Entwicklung (Jahr)', $this->stepDown($d12, $c['jahr']['pct12']), $c['jahr']['max'], sprintf('%s %% zum Vorjahr', $this->f($d12))),
            ];
            $up = $u3 >= $c['up_pct3'];
        } else {
            [$d3, $d12] = [$m['abs3'], $m['abs12']];
            $dims = [
                $this->dim('Richtung (3 Monate)', $this->stepDown($d3, $c['richtung']['pts3']), $c['richtung']['max'], sprintf('%s Punkte in 3 Monaten', $this->f($d3))),
                $this->dim('Entwicklung (Jahr)', $this->stepDown($d12, $c['jahr']['pts12']), $c['jahr']['max'], sprintf('%s Punkte zum Vorjahr', $this->f($d12))),
            ];
            $up = $d3 >= $c['up_pts3'];
        }

        return $this->result($dims, $m, 'mid') + ['chance' => $up ? 'Aufwärtstrend: Anstieg in den letzten 3 Monaten' : null];
    }

    private function result(array $dims, array $m, string $impact): array
    {
        $max = array_sum(array_column($dims, 'max'));
        $score = array_sum(array_column($dims, 'score'));
        $ratio = $max > 0 ? $score / $max : 0.0;
        $level = 'stable';
        foreach (['watch', 'elevated', 'critical'] as $l) {
            if ($ratio >= $this->cfg['levels'][$l]) {
                $level = $l;
            }
        }
        $drivers = array_map(fn ($d) => $d['text'], array_filter($dims, fn ($d) => $d['score'] > 0));

        return ['level' => $level, 'score' => $score, 'max' => $max, 'ratio' => round($ratio, 3), 'dimensions' => $dims, 'impact' => $impact, 'urgency' => $this->cfg['urgency'][$level][$impact],
            'headline' => $drivers ? implode(' · ', $drivers) : 'Keine Auffälligkeit in den verfügbaren Daten.', 'last' => $m['last'], 'last_month' => $m['month'], 'pct1' => $m['pct1'], 'pct3' => $m['pct3'], 'pct12' => $m['pct12'],
            'abs3' => $m['abs3'], 'abs12' => $m['abs12'], 'methodology' => $this->cfg['version']];
    }

    private function unclear(array $points, string $impact): array
    {
        return ['level' => 'unclear', 'score' => 0, 'max' => 0, 'ratio' => null, 'dimensions' => [], 'impact' => $impact, 'urgency' => $this->cfg['urgency']['unclear'][$impact], 'chance' => null,
            'headline' => 'Datenlücke: zu wenig Verlauf für eine Bewertung ('.count($points).' von mindestens '.$this->cfg['min_points'].' Monatswerten)', 'last' => $points ? end($points)[1] : null, 'last_month' => $points ? end($points)[0] : null,
            'pct1' => null, 'pct3' => null, 'pct12' => null, 'abs3' => null, 'abs12' => null, 'methodology' => $this->cfg['version']];
    }

    /** @return array<string,mixed>|null null = zu wenig Verlauf */
    private function metrics(array $points): ?array
    {
        $n = count($points);
        if ($n < $this->cfg['min_points']) {
            return null;
        }
        $v = array_map(fn ($p) => (float) $p[1], $points);
        $last = $v[$n - 1];
        $pct = fn (float $a, float $b) => $b != 0.0 ? ($a / $b - 1) * 100 : 0.0;
        $ch3 = [];
        for ($i = 3; $i < $n; $i++) {
            $ch3[] = $pct($v[$i], $v[$i - 3]);
        }
        $mean = array_sum($ch3) / count($ch3);
        $var = array_sum(array_map(fn ($x) => ($x - $mean) ** 2, $ch3)) / count($ch3);

        return ['last' => $last, 'month' => $points[$n - 1][0], 'pct1' => $pct($last, $v[$n - 2]), 'pct3' => $pct($last, $v[$n - 4]), 'pct12' => $pct($last, $v[$n - 13]),
            'abs3' => $last - $v[$n - 4], 'abs12' => $last - $v[$n - 13], 'sigma3' => sqrt($var)];
    }

    /** Höchste Stufe, deren Schwelle erreicht (>=) ist. */
    private function step(float $x, array $steps): int
    {
        foreach ($steps as [$limit, $pts]) {
            if ($x >= $limit) {
                return $pts;
            }
        }

        return 0;
    }

    /** Höchste Stufe, deren Schwelle unterschritten (<=) ist (fallende Werte). */
    private function stepDown(float $x, array $steps): int
    {
        foreach ($steps as [$limit, $pts]) {
            if ($x <= $limit) {
                return $pts;
            }
        }

        return 0;
    }

    private function dim(string $label, int $score, int $max, string $text): array
    {
        return ['label' => $label, 'score' => $score, 'max' => $max, 'text' => $text];
    }

    private function f(float $v): string
    {
        return ($v > 0 ? '+' : '').number_format($v, 1, ',', '.');
    }
}
