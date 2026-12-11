<?php

/*
 * LogisticsRadar – Methodik (versioniert). Reine Rechenregeln; Änderungen hier = neue Version + Eintrag im docs/CHANGELOG.md.
 * Grundsätze wie bei den anderen Radaren: Datenlücke statt Ersatzwert, dünne Datenlage = „Unklar“ (nie Entwarnung).
 * Die Schwellen sind Startwerte (Schritt 1) und werden mit dem Verlauf der Messwerte überprüft.
 */
return [
    'version' => '1.5.0',   // 1.5.0: Lage der Länder von Start und Ziel fließt in die Streckenbewertung; 1.4.0: Wetter auf deutschen Straßen zusätzlich aus den DWD-Warnungen je Bundesland
    'since' => '2026-12-09',

    // Lage = Summe der Punkte ÷ Summe der Höchstpunkte der Dimensionen MIT Daten. Stufen ab diesem Anteil.
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],
    'min_dimensions' => 2,

    'dimensions' => [
        'sperren' => ['label' => 'Streckensperrungen', 'max' => 3],
        'stau' => ['label' => 'Verkehrsmeldungen (Stau, Unfall)', 'max' => 2],
        'kosten' => ['label' => 'Treibstoffkosten (Diesel)', 'max' => 2],
        'bunker' => ['label' => 'Treibstoffkosten (Rohöl Brent)', 'max' => 2],
        'wetter' => ['label' => 'Wetterwarnungen', 'max' => 2],
        'haefen' => ['label' => 'Häfen (Schiffsanläufe)', 'max' => 4],
        'engstellen' => ['label' => 'Seewege-Engstellen', 'max' => 3],
        'rhein' => ['label' => 'Wasserstand Rhein', 'max' => 4],
        'donau' => ['label' => 'Wasserstand Donau', 'max' => 4],
        'hubs' => ['label' => 'Wetter an Frachtdrehkreuzen', 'max' => 4],
    ],

    // Welche Dimensionen für welchen Verkehrsträger gelten. Schiene und Luft: in Schritt 1 keine Dimension (Datenlücke).
    'modes' => [
        'strasse' => ['name' => 'Straße (Lkw)', 'dimensions' => ['sperren', 'stau', 'kosten', 'wetter']],
        'schiene' => ['name' => 'Schiene', 'dimensions' => [], 'gap' => 'keine offene Schnittstelle für Störungen und Streckensperren (DB, ÖBB, SBB) – folgt, sobald es belastbare Daten gibt'],
        'see' => ['name' => 'See', 'dimensions' => ['haefen', 'engstellen', 'bunker']],
        'binnen' => ['name' => 'Binnenschiff', 'dimensions' => ['rhein', 'donau', 'kosten']],
        // Luft: in dieser Stufe nur das Flughafenwetter (Betriebsbedingungen) – deshalb genügt hier eine Dimension; Frachtraten, Kapazität und Flugverkehr sind Datenlücke.
        'luft' => ['name' => 'Luft', 'dimensions' => ['hubs'], 'min_dimensions' => 1, 'gap' => 'nur monatliche Eurostat-Zahlen mit rund 3 Monaten Verzug, Live-Flugdaten sind nur nicht-kommerziell frei'],
    ],

    // [Schwelle, Punkte] – höchste passende Stufe zählt.
    'strasse' => [
        'sperren' => [[8, 3], [4, 2], [2, 1]],        // aktuelle Streckensperrungen auf den beobachteten Autobahnen (Deutschland)
        'stau' => [[80, 2], [40, 1]],                 // aktuelle Verkehrsmeldungen (Stau, Unfall, angespannte Lage)
        'diesel_week_pct' => [[8, 2], [4, 1]],        // Diesel gegenüber der Vorwoche
        'wetter_dwd' => [[3, 2], [1, 1]],             // Bundesländer mit Unwetterwarnung (Stufe 3+; jede extreme Warnung zählt zusätzlich doppelt): ab 1 = 1 Punkt, ab 3 = 2 Punkte
        'wetter' => [[3, 2], [2, 1]],                 // höchste amtliche Warnstufe im Markt: 2 = orange, 3 = rot (1 = gelb zählt nicht)
    ],
    'see' => [
        'ports_flagged' => [[3, 4], [2, 3], [1, 1]],  // Häfen mit auffälligem Rückgang der Anläufe (Abweichung zu den 28 Tagen davor)
        'chokepoints_flagged' => [[2, 3], [1, 2]],    // markierte Seewege-Engstellen
        'brent_30d_pct' => [[20, 2], [10, 1]],        // Rohöl Brent gegenüber vor 30 Tagen (Schiffstreibstoff folgt dem Rohöl)
    ],
    'luft' => [
        'min_airports' => 5,                                  // weniger Flughäfen mit aktueller Meldung = Datenlücke
        'hubs_restricted' => [[5, 4], [3, 3], [2, 2], [1, 1]], // Drehkreuze mit beschränktem Betrieb (Instrumentenflugwetter, Gewitter/Eisregen, Böen ab 35 kt)
    ],
    'binnen' => [
        // Rhein: Wasserstand ÷ gleichwertiger Wasserstand (GlW) des Pegels; kleiner als Schwelle ⇒ Punkte. Hochwasser (Schifffahrtssperre) = 4.
        'rhein_ratio' => [[0.70, 4], [0.85, 3], [1.0, 2]],
        // Donau: Anteil der bewerteten Pegel mit Einstufung „niedrig“ (unter mittlerem Niedrigwasser); Hochwasser an einem Pegel = 4.
        'donau_low_share' => [[0.75, 3], [0.40, 2], [0.20, 1]],
        'high_points' => 4,
        'diesel_week_pct' => [[8, 2], [4, 1]],        // Diesel (Binnenschiffe fahren mit Gasöl) gegenüber der Vorwoche
    ],

    // Knoten für „Meine Routen“ (Autobahn): Schwellen je Autobahn für den Status des Knotens – Startwerte.
    'route_nodes' => ['road' => ['closures_watch' => 1, 'closures_high' => 3, 'warnings_watch' => 10, 'warnings_high' => 25]],

    // Länder von Start und Ziel einer Strecke („Meine Routen“): Lage des Landes (Lieferanten-Radar: Naturereignisse, Reisehinweise, Stabilität, Rechtsstaat, Sanktionen)
    // wird wie ein Knoten behandelt: stable → ok, watch → watch, elevated → high, critical → crit; „Unklar“ = Datenlücke (benannt, nie Entwarnung).
    // Ist der Verkehrsträger selbst „Unklar“, machen ruhige Länder allein die Strecke nicht „unauffällig“ (bleibt „Unklar“); schlechte Länder zählen immer.
    'country_nodes' => ['stable' => 'ok', 'watch' => 'watch', 'elevated' => 'high', 'critical' => 'crit', 'unclear' => 'gap'],

    // Wichtigkeit (Startwert: mittel; mit „Meine Routen“ wird sie je Strecke aus der Angabe des Kunden abgeleitet).
    'impact_default' => 'mid',

    // Handlungsdringlichkeit = Lage × Wichtigkeit (gleiche Matrix wie bei den anderen Radaren).
    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
