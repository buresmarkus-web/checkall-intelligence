<?php

/*
 * Gartenbau (im Rohstoff-Radar): Blumen und Pflanzen – Einfuhr aus dem EU-Außenhandel (Eurostat Comext, monatlich, rund 3 Monate Verzug) und Dünger-Erzeugerpreise.
 * Keine Marktpreise für Schnittblumen, Topf-/Beetpflanzen, Erde oder Pflanzenschutz: dafür gibt es keine offene Quelle (siehe docs/BLUMEN_PFLANZEN_DATEN.md).
 */
return [
    // Warencodes (HS) des Außenhandels
    'products' => [
        '0603' => 'Schnittblumen',
        '0602' => 'Lebende Pflanzen (Topf-, Beet-, Gehölzpflanzen)',
        '0601' => 'Zwiebeln und Knollen (Blumenzwiebeln)',
    ],

    // Meldeländer, für die Eurostat Handelsdaten führt (Markt => Comext-Meldeland). Die Schweiz ist kein EU-Meldeland: Datenlücke.
    'reporters' => ['AT' => 'AT', 'DE' => 'DE'],

    // Herkunftsländer, die einzeln gezeigt werden (Comext-Partnercode = ISO2); „WORLD“ = alle Länder zusammen.
    'partners' => ['NL', 'KE', 'EC', 'ET', 'CO', 'IT', 'DK', 'PL', 'BE'],

    // Wie weit zurück Monatswerte geholt werden (Monate) – 24 für den Vorjahresvergleich plus Reserve.
    'months' => 30,
];
