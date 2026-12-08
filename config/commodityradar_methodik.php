<?php

/*
 * CommodityRadar – Methodik (versioniert). Reine Rechenregeln; Änderungen hier = neue Version + Eintrag im docs/CHANGELOG.md.
 * Grundsätze wie in den anderen Radaren: Datenlücke statt Ersatzwert, dünne Datenlage = „Unklar“ (nie Entwarnung),
 * fallende Preise sind Einkaufschancen und senken die Lage nicht.
 */
return [
    'version' => '1.2.0',
    'since' => '2026-12-09',

    // Lage = Summe der Punkte ÷ Summe der Höchstpunkte der Dimensionen MIT Daten. Stufen ab diesem Anteil.
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],

    // Mindestens so viele Dimensionen müssen Daten haben, sonst „Unklar“.
    'min_dimensions' => 2,

    'dimensions' => [
        'price' => ['label' => 'Preis', 'max' => 4],
        'volatility' => ['label' => 'Schwankung', 'max' => 2],
        'currency' => ['label' => 'Währung', 'max' => 2],
        'events' => ['label' => 'Ereignisse & Wetter', 'max' => 2],
    ],

    // Ereignisse & Wetter (ab 1.2.0): (1) Seewege-Engstellen, die für die Gruppe eine Rolle spielen und gerade auffällig sind (PortWatch-Kennzeichnung);
    // (2) Klimaphänomen El Niño / La Niña, wenn der Rohstoff dafür bekannt empfindlich ist. Allgemeine klimatologische Einschätzung, keine Ernteprognose.
    // Punkte: auffällige Engstelle 1 (zwei oder mehr: 2); Klima moderat 1, stark/sehr stark 2; Summe höchstens 2. Keine relevante Quelle abrufbar = Datenlücke.
    'events' => [
        'chokepoints' => [
            'metalle' => ['Suezkanal', 'Bab-el-Mandeb (Rotes Meer)', 'Panamakanal'],
            'landwirtschaft' => ['Suezkanal', 'Bab-el-Mandeb (Rotes Meer)', 'Panamakanal', 'Bosporus'],
            'duenger' => ['Suezkanal', 'Bab-el-Mandeb (Rotes Meer)', 'Bosporus'],
            'holz' => ['Suezkanal', 'Panamakanal'],
            'edelmetalle' => [],
        ],
        'chokepoint_points' => [[2, 2], [1, 1]],   // [Anzahl auffälliger Engstellen ab, Punkte]
        'enso_points' => ['sehr stark' => 2, 'stark' => 2, 'moderat' => 1],
        'enso_sensitive' => [
            'El Niño' => ['palmoel', 'reis', 'zucker', 'kaffee_robusta', 'kakao', 'weizen', 'weizen_hart'],
            'La Niña' => ['sojabohnen', 'sojaoel', 'sojaschrot', 'mais', 'weizen_hart', 'weizen'],
        ],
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

    // Anfälligkeit (dauerhaft, getrennt von der Lage – wie im FreshRadar): Wie stark hängt der Bezug an wenigen Lieferländern? HHI = Summe der quadrierten Anteile (0–1).
    // Lieferland laut Zoll: bei Käufen innerhalb der EU das Versandland, nicht immer das Ursprungsland. Zu kurzer Zeitraum = Datenlücke.
    // „Niedrig“ wird nur behauptet, wenn die Importe nicht überwiegend (ab 'eu_share_unreliable') aus EU-Ländern kommen – sonst könnte ein konzentrierter Ursprung dahinter verborgen sein (nicht aussagekräftig).
    'vulnerability' => ['min_months' => 6, 'hhi_high' => 0.60, 'hhi_mid' => 0.35, 'top_share_high' => 0.80, 'eu_share_unreliable' => 0.50],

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
