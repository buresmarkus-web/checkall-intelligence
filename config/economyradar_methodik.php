<?php

/*
 * Methodik für Industriematerialien (Erzeugerpreise) und Wirtschaftslage (Konjunktursignale) – versioniert. Reine Rechenregeln; Änderung = neue Version + CHANGELOG.
 * Datenlücke statt Ersatzwert; zu wenig Verlauf = „Unklar“ (nie Entwarnung). Schwellen sind Startwerte und werden mit dem Verlauf überprüft.
 */
return [
    'version' => '1.0.0',
    'since' => '2026-12-10',
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],
    'min_points' => 14,   // so viele Monatswerte braucht eine Bewertung (12 Monate Rückblick + Vergleich)

    // Materialpreise (steigende Preise = Risiko; fallende = Einkaufschance, senken die Lage nicht)
    'price' => [
        'kurz' => ['max' => 3, 'z' => [[2.0, 3], [1.5, 2], [1.0, 1]]],      // 3-Monats-Veränderung gemessen an der üblichen Schwankung (Vielfaches der Standardabweichung)
        'jahr' => ['max' => 2, 'pct' => [[10.0, 2], [5.0, 1]]],             // Veränderung zum Vorjahr in %
        'tempo' => ['max' => 2, 'pct' => [[2.0, 2], [1.0, 1]]],             // Veränderung zum Vormonat in %
        'sigma_floor' => 0.5,                                                // Untergrenze der üblichen 3-Monats-Schwankung (Prozentpunkte)
        'chance_pct3' => -3.0,                                               // Preis fällt in 3 Monaten um mindestens so viel → Einkaufschance
    ],

    // Konjunktursignale (fallende Werte = Abschwung-Signal; steigende = Aufschwung, getrennt gezeigt)
    'activity' => [
        'index' => ['richtung' => ['max' => 3, 'pct3' => [[-4.0, 3], [-2.5, 2], [-1.0, 1]]], 'jahr' => ['max' => 2, 'pct12' => [[-5.0, 2], [-2.0, 1]]], 'up_pct3' => 2.0],
        'balance' => ['richtung' => ['max' => 3, 'pts3' => [[-6.0, 3], [-4.0, 2], [-2.0, 1]]], 'jahr' => ['max' => 2, 'pts12' => [[-8.0, 2], [-4.0, 1]]], 'up_pts3' => 3.0],
    ],

    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
