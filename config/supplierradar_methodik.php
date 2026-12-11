<?php

/*
 * SupplierRadar – Methodik (versioniert). Reine Rechenregeln; Änderungen hier = neue Version + Eintrag im docs/CHANGELOG.md.
 * Bewertet werden ORTE UND LÄNDER, nicht Firmen. Datenlücke statt Ersatzwert; dünne Datenlage = „Unklar“ (nie Entwarnung).
 * Schwellen sind Startwerte und werden mit dem Verlauf überprüft.
 */
return [
    'version' => '1.3.0',
    'since' => '2026-12-11',   // 1.3.0: optionale Felder Einkaufsanteil und Lagerreichweite wirken auf Wichtigkeit/Dringlichkeit (sichtbar begründet); 1.2.0: Erdbeben (USGS) in „Naturereignisse“; 1.1.0: Dimension „Rechtsstaat und Korruption“; 1.0.0 vom 10.12.2026

    // Lage = Summe der Punkte ÷ Summe der Höchstpunkte der Dimensionen MIT Daten.
    'levels' => ['watch' => 0.20, 'elevated' => 0.40, 'critical' => 0.60],
    'min_dimensions' => 2,

    'dimensions' => [
        'natur' => ['label' => 'Naturereignisse und Wetter', 'max' => 3],
        'sicherheit' => ['label' => 'Reise- und Sicherheitshinweise', 'max' => 3],
        'stabilitaet' => ['label' => 'Politische Stabilität', 'max' => 2],
        'rechtsstaat' => ['label' => 'Rechtsstaat und Korruption', 'max' => 2],
        'sanktionen' => ['label' => 'Sanktionsregime', 'max' => 3],
    ],

    // Natur: GDACS-Alarmstufe Orange = 2, Rot = 3 Punkte; Erdbeben (USGS, nach Ortsangabe dem Land zugeordnet) ab Magnitude 5,5 = 1, 6,0 = 2, 6,5 = 3; amtliche Wetterwarnung (MeteoAlarm, nur Länder mit Feed) Stufe 3 = 2, Stufe 2 = 1. Es gilt der höhere Wert.
    'natur' => ['gdacs' => ['orange' => 2, 'red' => 3], 'meteoalarm' => [3 => 2, 2 => 1], 'quake' => [[6.5, 3], [6.0, 2], [5.5, 1]]],   // Erdbeben: stärkstes der letzten 7 Tage (Magnitude, ab …)

    // Sicherheit: Reisehinweis des Auswärtigen Amts: Reisewarnung 3, Teil- oder situationsbedingte Warnung 2, teilweise situationsbedingte Warnung 1, sonst 0 (siehe Collector).

    // Stabilität: Weltbank-Indikator „Politische Stabilität“ (−2,5 … +2,5, Jahreswert). Punkte, wenn der Wert höchstens … beträgt.
    'stabilitaet' => [[-1.0, 2], [-0.5, 1]],

    // Rechtsstaat und Korruption: Mittelwert aus „Rechtsstaat“ und „Korruptionskontrolle“ der Weltbank (−2,5 … +2,5). Punkte, wenn der Mittelwert höchstens … beträgt.
    'rechtsstaat' => [[-1.0, 2], [-0.5, 1]],

    // Sanktionen: Gegen das Land besteht ein EU-Sanktionsprogramm (Länderebene, kein Compliance-Screening) = 3 Punkte.
    'sanktionen' => ['regime' => 3],

    // Wichtigkeit des Lieferanten → Handlung. „Ersatz vorhanden“ senkt die Dringlichkeit um eine Stufe (sichtbar begründet).
    'urgency' => [
        'critical' => ['high' => 'now', 'mid' => 'now', 'low' => 'high'],
        'elevated' => ['high' => 'high', 'mid' => 'high', 'low' => 'watch'],
        'watch' => ['high' => 'watch', 'mid' => 'watch', 'low' => 'normal'],
        'stable' => ['high' => 'normal', 'mid' => 'normal', 'low' => 'normal'],
        'unclear' => ['high' => 'data', 'mid' => 'data', 'low' => 'normal'],
    ],
    // Optionale Angaben des Nutzers (nicht geprüft; ohne Angabe ändert sich nichts):
    // Einkaufsanteil ab … % hebt die Wichtigkeit um eine Stufe (niedrig → mittel → hoch).
    'share_high' => 30,
    // Lagerreichweite ab … Tagen wirkt wie „Ersatz vorhanden“ (zusammen höchstens eine Stufe tiefer); unter … Tagen eine Stufe höher (nur „Beobachten“ → „Hohe Aufmerksamkeit“ → „Sofort prüfen“).
    'stock_ok_days' => 30,
    'stock_low_days' => 7,
    'urgency_up' => ['watch' => 'high', 'high' => 'now'],
    'urgency_down' => ['now' => 'high', 'high' => 'watch', 'watch' => 'normal', 'normal' => 'normal', 'data' => 'data'],
];
