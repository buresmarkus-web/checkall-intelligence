<?php

/*
 * CommodityRadar – Methodik (versioniert). Reine Rechenregeln; Änderungen hier = neue Version + Eintrag im docs/CHANGELOG.md.
 * Grundsätze wie in den anderen Radaren: Datenlücke statt Ersatzwert, dünne Datenlage = „Unklar“ (nie Entwarnung),
 * fallende Preise sind Einkaufschancen und senken die Lage nicht.
 */
return [
    'version' => '1.0.0',
    'since' => '2026-12-08',

    // Lage = Summe der Punkte ÷ Summe der Höchstpunkte der Dimensionen MIT Daten. Stufen ab diesem Anteil.
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],

    // Mindestens so viele Dimensionen müssen Daten haben, sonst „Unklar“.
    'min_dimensions' => 2,

    'dimensions' => [
        'price' => ['label' => 'Preis', 'max' => 4],
        'volatility' => ['label' => 'Schwankung', 'max' => 2],
        'currency' => ['label' => 'Währung', 'max' => 2],
        'supply' => ['label' => 'Versorgung & Herkunft', 'max' => 4],
        'events' => ['label' => 'Ereignisse & Wetter', 'max' => 2],
    ],

    // Preis: Wie ungewöhnlich ist der Anstieg gemessen an der üblichen Schwankung dieses Rohstoffs?
    // z = Veränderung ÷ übliche Monatsschwankung (Standardabweichung der monatlichen Veränderungen der gespeicherten Jahre; für n Monate × √n).
    // Je Zeitraum Punkte ab Schwelle (höchste passende Stufe); Summe höchstens 4.
    'price' => [
        'min_history_months' => 36,   // darunter: Datenlücke
        'z_1m' => [[2.0, 2], [1.0, 1]],   // [Schwelle, Punkte] – als Paare, weil Kommazahlen als Schlüssel in PHP gerundet würden
        'z_3m' => [[2.0, 2], [1.0, 1]],
    ],

    // Schwankung: Ist die letzte Zeit unruhiger als üblich? Verhältnis der Schwankung der letzten 12 Monate zur Schwankung der gesamten gespeicherten Zeit.
    'volatility' => ['window_months' => 12, 'ratio' => [[1.5, 2], [1.2, 1]]],

    // Währung: Wie hat sich Ihre Währung gegenüber dem US-Dollar in 3 Monaten verändert? Verliert sie, wird der Einkauf rechnerisch teurer.
    'currency' => ['months' => 3, 'loss_pct' => [8 => 2, 4 => 1]],

    // Einkaufschance (nicht im Score): Rückgang ungewöhnlich stark, z-Wert ab Schwelle (negativ).
    'opportunity' => ['z_1m' => -1.5, 'z_3m' => -1.5],

    // Wichtigkeit: ohne Angabe „mittel“. Mit „Meine Rohstoffe“ aus dem Kostenanteil des Kunden (in %).
    'impact' => ['default' => 'mid', 'high_from_pct' => 10, 'mid_from_pct' => 3],

    // Handlungsdringlichkeit = Lage × Wichtigkeit (gleiche Matrix wie in den anderen Radaren).
    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
