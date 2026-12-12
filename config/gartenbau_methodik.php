<?php

/*
 * Gartenbau – Methodik (versioniert). Reine Rechenregeln; Änderung = neue Version + docs/CHANGELOG.md.
 * Grundsatz wie überall: Datenlücke statt Ersatzwert; zu wenig Verlauf = „Unklar“ (nie Entwarnung). Schwellen sind Startwerte und werden mit dem Verlauf überprüft.
 *
 * Einfuhr (Wert in Euro, Eurostat Comext): verglichen wird jeweils mit demselben Zeitraum des Vorjahres (Saison!). Sinkende Einfuhr ist ein HINWEIS auf Lieferprobleme
 * (oder schwächere Nachfrage) – sie sagt nicht, warum. Dünger: Erzeugerpreisindex wie bei den Industriematerialien (config/economyradar_methodik.php).
 */
return [
    'version' => '1.0.0',
    'since' => '2026-12-12',
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],

    'trade' => [
        // Rückgang der letzten 3 Monate zum selben Zeitraum des Vorjahres (in %): ab … Rückgang = Punkte
        'kurz' => ['max' => 3, 'pct' => [[-30.0, 3], [-20.0, 2], [-10.0, 1]]],
        // Rückgang der letzten 12 Monate zu den 12 Monaten davor
        'jahr' => ['max' => 2, 'pct' => [[-15.0, 2], [-8.0, 1]]],
        // Herkunftsland wird als Auffälligkeit genannt, wenn sein Anteil an den letzten 12 Monaten mindestens so groß ist und die Einfuhr der letzten 3 Monate um mindestens so viel sinkt
        'partner_share_min' => 0.08,
        'partner_drop_pct' => -25.0,
    ],

    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
