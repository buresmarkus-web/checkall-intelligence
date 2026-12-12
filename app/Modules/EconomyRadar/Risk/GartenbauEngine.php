<?php

namespace App\Modules\EconomyRadar\Risk;

/**
 * Reine Funktionen (kein Datenbank-/Netzzugriff): bewertet eine Einfuhr-Monatsreihe (Wert in Euro) gegen den Vorjahreszeitraum.
 * Eingabe: Punkte [[„2026-08“, 1234.0], …] aufsteigend. Fehlt ein Monat in den benötigten Zeiträumen oder ist der Vorjahreswert 0, steht „Unklar“ – nie Entwarnung.
 */
class GartenbauEngine
{
    public function __construct(private array $cfg) {}

    /** Summe der Monate [Ende − $back − ($n − 1) … Ende − $back] oder null, wenn einer fehlt. */
    public static function window(array $map, string $last, int $n, int $back = 0): ?float
    {
        $sum = 0.0;
        for ($i = $back; $i < $back + $n; $i++) {
            $m = date('Y-m', strtotime($last.'-01 -'.$i.' months'));
            if (! isset($map[$m])) {
                return null;
            }
            $sum += $map[$m];
        }

        return $sum;
    }

    /** @return array{level:string,urgency:string,headline:string,pct3:?float,pct12:?float,sum3:?float,sum12:?float,last_month:?string,dimensions:list<array>,reasons:list<string>} */
    public function trade(array $points): array
    {
        $map = [];
        foreach ($points as [$m, $v]) {
            is_numeric($v) && $map[(string) $m] = (float) $v;
        }
        ksort($map);
        $last = array_key_last($map);
        $unclear = fn (string $why) => ['level' => 'unclear', 'urgency' => 'data', 'headline' => 'Datenlücke: '.$why, 'pct3' => null, 'pct12' => null, 'sum3' => null, 'sum12' => null, 'last_month' => $last, 'dimensions' => [], 'reasons' => []];
        if ($last === null || count($map) < 15) {
            return $unclear('zu wenig Verlauf für den Vorjahresvergleich');
        }
        $s3 = self::window($map, $last, 3);
        $p3 = self::window($map, $last, 3, 12);
        if ($s3 === null || $p3 === null) {
            return $unclear('in den letzten Monaten fehlen Werte');
        }
        if ($p3 <= 0) {
            return $unclear('im Vorjahreszeitraum keine Einfuhr gemeldet – kein Vergleich möglich');
        }
        $pct3 = ($s3 / $p3 - 1) * 100;
        $s12 = self::window($map, $last, 12);
        $p12 = self::window($map, $last, 12, 12);
        $pct12 = ($s12 !== null && $p12 !== null && $p12 > 0) ? ($s12 / $p12 - 1) * 100 : null;
        $t = $this->cfg['trade'];
        $dims = [$this->dim('Einfuhr (3 Monate)', $pct3, $t['kurz'], sprintf('%s %% in den letzten 3 Monaten zum Vorjahreszeitraum', $this->f($pct3)))];
        $pct12 !== null && $dims[] = $this->dim('Einfuhr (12 Monate)', $pct12, $t['jahr'], sprintf('%s %% in 12 Monaten zu den 12 Monaten davor', $this->f($pct12)));
        $max = array_sum(array_column($dims, 'max'));
        $ratio = $max > 0 ? array_sum(array_column($dims, 'score')) / $max : 0.0;
        $level = 'stable';
        foreach (['watch', 'elevated', 'critical'] as $l) {
            if ($ratio >= $this->cfg['levels'][$l]) {
                $level = $l;
            }
        }
        $reasons = array_values(array_map(fn ($d) => $d['text'], array_filter($dims, fn ($d) => $d['score'] > 0)));

        return ['level' => $level, 'urgency' => $this->cfg['urgency'][$level]['mid'], 'pct3' => $pct3, 'pct12' => $pct12, 'sum3' => $s3, 'sum12' => $s12, 'last_month' => $last,
            'headline' => $reasons ? implode(' · ', $reasons) : sprintf('Einfuhr %s %% zum Vorjahreszeitraum (3 Monate)', $this->f($pct3)), 'dimensions' => $dims, 'reasons' => $reasons];
    }

    private function dim(string $label, float $pct, array $rule, string $text): array
    {
        $score = 0;
        foreach ($rule['pct'] as [$limit, $points]) {   // Rückgang ab …: höchste passende Stufe
            if ($pct <= $limit) {
                $score = max($score, $points);
            }
        }

        return ['label' => $label, 'score' => $score, 'max' => $rule['max'], 'text' => $text];
    }

    private function f(float $v): string
    {
        return ($v > 0 ? '+' : '').number_format($v, 1, ',', '.');
    }
}
