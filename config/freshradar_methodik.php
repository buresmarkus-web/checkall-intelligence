<?php

/*
 * FreshRadar Methodik – versionierte Konfiguration (Gewichte, Schwellen, Deckel).
 * Jede Änderung: Version erhöhen, docs/CHANGELOG.md und docs/METHODIK_V3.md ergänzen.
 * Die Risikoberechnung ist reine Rechnung auf diesen Werten (kein Netzzugriff).
 */
return [
    'version' => '3.3.0',
    'since' => '2026-12-07',

    // Obergrenze je Dimension (Punktebudget). 'group': acute = aktuelles Signal, structural = dauerhafte Verwundbarkeit.
    'dimensions' => [
        'weather'   => ['label' => 'Wetterwarnungen',            'max' => 4, 'group' => 'acute'],
        'events'    => ['label' => 'Globale Ereignisse',         'max' => 2, 'group' => 'acute'],      // 2 statt 4: Rot/Orange × 0,5 ist hier die erreichbare Obergrenze
        'prices'    => ['label' => 'Preise & Kosten',            'max' => 4, 'group' => 'acute'],
        'import'    => ['label' => 'Importabhängigkeit',         'max' => 5, 'group' => 'structural'],
        'logistics' => ['label' => 'Logistik & Transit',         'max' => 4, 'group' => 'structural'],
        'quality'   => ['label' => 'Qualität & Haltbarkeit',     'max' => 3, 'group' => 'structural'],
    ],

    // LAGE = aktuelle Signale (Wetter, Ereignisse, Preise). Lage-Wert 0–100 = Punkte der akuten Dimensionen ÷ deren Obergrenzen × 100.
    // Grenzen als Anteil der akuten Obergrenzen. Startwerte, nach 4 Wochen Echtdaten neu kalibrieren (im CHANGELOG festhalten).
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],

    // ANFÄLLIGKEIT = dauerhafte Eigenschaften (Herkunftskonzentration, Weg, Haltbarkeit). Sie ändert die Lage nicht von allein,
    // verstärkt aber ein vorhandenes Signal von „Beobachten“ auf „Erhöht“ (nie auf „Kritisch“) und wird getrennt ausgewiesen („stabil, aber anfällig“).
    'vulnerability' => ['high' => 0.60, 'medium' => 0.40],

    // Treiber-Regel: ein einzelnes akutes Signal darf nicht im Durchschnitt untergehen.
    'escalation' => [
        'watch_share' => 0.5,       // ein akutes Signal ≥ 50 % seiner Obergrenze → mindestens „Beobachten“
        'elevated_share' => 0.75,   // ≥ 75 % → mindestens „Erhöht“
        'critical_count' => 2,      // zwei akute Signale ≥ 75 % → „Kritisch“
        'escalating' => ['weather', 'events'], // nur diese Signale können allein eskalieren (Preise gelten für alle Sorten gleich)
        'min_acute_dimensions' => 2, // darunter entscheidet nur ein einzelnes starkes Signal, sonst „Unklar“
    ],

    // Datenabdeckung: Anteil belegter Dimensionen (teilweise belegt zählt halb). Darunter nie „Stabil“, sondern „Unklar“.
    'coverage' => ['high' => 0.9, 'medium' => 0.6],

    'weather' => [
        'severity_points' => [0 => 0, 1 => 1, 2 => 2, 3 => 3],
        // Ersatz bei Ländern ohne amtliche Warnquelle: Vorhersage (nicht amtlich), nur Frost/Hitze/Sturm, auf 2 Punkte gedeckelt.
        'forecast' => [
            'cap' => 2,
            'frost_days' => [2 => 3, 1 => 2],        // Frosttage in 7 Tagen => Punkte
            'heat_days' => [4 => 3, 2 => 2, 1 => 1],
            'wind_ms' => [19.5 => 3, 14.0 => 1],      // mittlerer Wind (≈ 70 bzw. 50 km/h)
        ],
    ],
    'events' => ['red' => 2, 'orange' => 1, 'cap' => 4, 'factor' => 0.5],
    'import' => [
        'hhi_factor' => 5, 'max_age_months' => 6,
        // Der jüngste Monat ist oft erst teilweise gemeldet. Ein Monat gilt als vollständig, wenn er mindestens
        // 70 % der üblichen Partnerzahl (Median der letzten 12 Monate, mindestens 5) hat. HHI über die letzten 3 vollständigen Monate.
        'min_partners' => 5, 'complete_share' => 0.7, 'window_months' => 3,
    ],
    'prices' => [
        'hicp_divisor' => 4, 'hicp_max_age_months' => 5,
        // increase_only: nur steigende Preise/Kosten zählen als Risiko, Rückgang = neutral (weder Risiko noch Entwarnung).
        // absolute: wie Methodik v2 (jede Veränderung zählt).
        'mode' => 'increase_only',
        'fx_steps' => [6 => 3, 3 => 2, 1 => 1],        // Kostenanstieg der Herkunftswährung ggü. EUR in 30 Tagen (%)
        'power_steps' => [25 => 3, 10 => 2, 3 => 1],   // Anstieg Strom (Vorschau ggü. 7 Tage, %)
        'power_weight' => ['storable' => 1.0, 'fresh' => 0.4],
        // Dieselpreis AT (EU Oil Bulletin, Wochenwert): Anstieg gegenüber 4 Wochen davor (%) → Punkte, mal Gewicht (Transportkosten wirken auf alle Sorten gleich;
        // das halbe Gewicht verhindert, dass ein Kostenfaktor allein die Preis-Dimension dominiert). Nur Anstiege zählen; Daten älter als 'diesel_max_age_days' = Lücke.
        'diesel_steps' => [8 => 3, 4 => 2, 2 => 1],
        'diesel_weight' => 0.5, 'diesel_weeks' => 4, 'diesel_max_age_days' => 21,
        // Einkaufschancen: Preisrückgänge ändern den Risiko-Score NICHT (ein günstiger Preis sagt nichts über die Verfügbarkeit),
        // werden aber getrennt als Hinweis ausgewiesen. Ab 'extreme_drop' zusätzlich mit Warnung „Ursache prüfen“
        // (Überangebot, Qualitätsproblem oder Nachfrageeinbruch).
        'opportunity' => [
            'hicp_drop_pct' => -2.0,      // Verbraucherpreise Jahresrate (%) bis hierhin oder darunter
            'fx_cost_drop_pct' => -3.0,   // Einkaufskosten der Herkunftswährung in 30 Tagen (%)
            'power_drop_pct' => -10.0,    // Strom Vorschau ggü. 7 Tage (%)
            'diesel_drop_pct' => -5.0,    // Diesel AT über 4 Wochen (%), nur Anzeige Disposition
            'extreme_drop_pct' => -10.0,  // Verbraucherpreise: ab hier Zusatz „Ursache prüfen“
        ],
    ],
    'logistics' => [
        'origin' => ['lat' => 48.2082, 'lon' => 16.3738],   // Wien
        'distance_steps' => [1000 => 0, 3000 => 1, 6000 => 2], 'distance_max_points' => 3,
        'non_eu' => 2, 'brenner_country' => 'IT', 'brenner' => 1,
    ],
    'quality' => [
        'durability' => ['kurz' => 2, 'mittel' => 1, 'lang' => 0],
        'eppo' => ['per_pest' => 0.3, 'cap' => 1.0],
        'rasff' => ['per_notification' => 0.1, 'cap' => 0.5],   // je Meldung für das Herkunftsland (30 Tage), höchstens +0,5   // je neu reguliertem Schädling (letzte 2 Jahre), höchstens +1,0
    ],

    // Business Impact (Wichtigkeit, 0–100) – proxy-basiert, keine Umsatzmessung.
    'impact' => [
        'weights' => ['market' => 0.40, 'concentration' => 0.25, 'season' => 0.15, 'substitution' => 0.20],
        'season' => ['ernte' => 1.0, 'saison' => 1.0, 'lager' => 0.7, 'zwischensaison' => 0.5, 'import' => 0.4],
        'levels' => ['high' => 70, 'mid' => 40],
        'min_months_for_market' => 9,
    ],

    // Markt-Sicht (nur Anzeige, nicht im Score): Konzentration nach HHI; heimischer Angebotsanteil = AT-Ernte ÷ (AT-Ernte + Importmenge 12 Monate).
    'market' => ['hhi_mid' => 0.25, 'hhi_high' => 0.5, 'window_months' => 12],

    // Regionen-Sicht: ein Herkunftsland mit mindestens so vielen Sorten gilt als Klumpen (Ausfall träfe viele Sorten zugleich). Startwert.
    'regions' => ['cluster_min_products' => 5],

    // Handlungsdringlichkeit = Lage × Wichtigkeit (ersetzt „Decision Priority“ und die alte Risiko×Gewicht-Priorität).
    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch'    => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable'   => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear'  => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
];
