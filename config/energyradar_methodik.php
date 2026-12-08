<?php

/*
 * EnergyRadar – Methodik (versioniert). Reine Rechenregeln; Änderungen hier = neue Version + Eintrag im docs/CHANGELOG.md.
 * Grundsätze wie FreshRadar: Datenlücke statt Ersatzwert, dünne Datenlage = „Unklar“ (nie Entwarnung), fallende Preise sind
 * Einkaufschancen und senken die Lage nicht.
 */
return [
    'version' => '1.2.0',
    'since' => '2026-12-10',

    // Lage = Summe der Punkte ÷ Summe der Höchstpunkte der Dimensionen MIT Daten. Stufen ab diesem Anteil.
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],

    // Mindestens so viele Dimensionen müssen Daten haben, sonst „Unklar“.
    'min_dimensions' => 2,

    'dimensions' => [
        'price' => ['label' => 'Preis & Volatilität', 'max' => 4],
        'supply' => ['label' => 'Versorgung & Netz', 'max' => 4],
        'potential' => ['label' => 'Erzeugungspotenzial (Wetter)', 'max' => 4],
        'events' => ['label' => 'Ereignisse & Seewege', 'max' => 2],
    ],

    // Welche Dimensionen für welchen Energieträger gelten. Wasserkraft, Wind, Photovoltaik, Biomasse, Kohle, Atom und CO₂ werden in 1.0.0 noch nicht bewertet.
    'carriers' => [
        'strom' => ['name' => 'Strom', 'dimensions' => ['price', 'supply', 'potential']],
        'gas' => ['name' => 'Erdgas', 'dimensions' => ['price', 'supply', 'events']],
        'oel' => ['name' => 'Öl & Treibstoffe', 'dimensions' => ['price', 'events']],
    ],

    // Anfälligkeit (ab 1.2.0, getrennt von der Lage): Importabhängigkeit des Energieträgers in % (Eurostat, Jahreswert). Strom: kein Jahreswert vorhanden → Datenlücke
    // (der aktuelle Netto-Import fließt als „Versorgung“ in die Lage). Schweiz: von Eurostat nicht gemeldet → Datenlücke.
    'vulnerability' => ['high_pct' => 90, 'mid_pct' => 60],

    // Preis-Stufen: Anstieg in % ab Schwelle ⇒ Punkte (höchste passende Stufe zählt).
    'price' => [
        'strom_vs_week' => [100 => 3, 50 => 2, 25 => 1],      // Tagesschnitt gegenüber Schnitt der letzten 7 Tage
        'strom_peak_ratio' => ['min' => 2.0, 'points' => 1],  // höchster Stundenwert ÷ 7-Tage-Schnitt
        'gas_vs_month' => [30 => 3, 15 => 2, 8 => 1],         // Monatspreis gegenüber Vormonat
        'gas_vs_year' => [100 => 1, 50 => 1],                 // Monatspreis gegenüber Vorjahr (höchstens +1)
        'brent_vs_30d' => [20 => 3, 10 => 2, 5 => 1],         // Brent gegenüber vor 30 Tagen
        'diesel_vs_week' => [4 => 1],                         // Diesel gegenüber Vorwoche
    ],

    // Versorgung: Netto-Import in % der Last (nur Strom). Gas: Speicherfüllstand folgt, bis dahin Datenlücke.
    'supply' => ['import_share' => [45 => 3, 30 => 2, 15 => 1]],

    // Erzeugungspotenzial (nur Strom): Wie viel vom erwarteten Verbrauch decken Wind und Sonne in den nächsten Stunden (Day-Ahead-Prognose)
    // im Vergleich zu den letzten 7 Tagen zur gleichen Tageszeit? Rückgang in % ab Schwelle ⇒ Punkte. Dazu +1, wenn in einem 6-Stunden-Fenster
    // weniger als 'below_pct' % des Verbrauchs gedeckt sind (Dunkelflaute). Zu kurzer Prognosezeitraum oder fehlender Vergleich = Datenlücke.
    'potential' => ['min_hours' => 6, 'drop_vs_week' => [50 => 3, 30 => 2, 15 => 1], 'dark' => ['below_pct' => 10, 'points' => 1]],

    // Ereignisse: markierte Seewege (IMF PortWatch) je angekreuztem Weg ein Punkt, höchstens 2.
    'events' => ['chokepoints' => ['Straße von Hormus', 'Bab-el-Mandeb (Rotes Meer)', 'Suezkanal'], 'cap' => 2],

    // Einkaufschancen (nicht im Score): Rückgang in % ab Schwelle.
    'opportunity' => ['strom_vs_week' => -10, 'gas_vs_month' => -5, 'brent_vs_30d' => -8, 'diesel_vs_week' => -2],

    // Wichtigkeit je Markt (kuratierter Startwert, noch keine Verbrauchsdaten): high | mid | low.
    'impact' => [
        'AT' => ['strom' => 'high', 'gas' => 'high', 'oel' => 'mid'],
        'DE' => ['strom' => 'high', 'gas' => 'high', 'oel' => 'mid'],
        'CH' => ['strom' => 'high', 'gas' => 'mid', 'oel' => 'mid'],
    ],

    // Handlungsdringlichkeit = Lage × Wichtigkeit (gleiche Matrix wie FreshRadar).
    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
