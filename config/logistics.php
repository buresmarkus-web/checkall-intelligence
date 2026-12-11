<?php

/**
 * LogisticsRadar: Stammdaten der gemessenen Orte (Häfen, Pegel, Autobahnen). Geografische Festlegungen, keine Momentaufnahmen.
 * Schritt 1 (Beta): See, Binnenschiff, Straße Deutschland. Schiene und Luft: noch nicht angebunden (Datenlücke).
 */
return [
    'modes' => [
        'strasse' => ['name' => 'Straße (Lkw)', 'icon' => 'truck'],
        'schiene' => ['name' => 'Schiene', 'icon' => 'train'],
        'see' => ['name' => 'See', 'icon' => 'ship'],
        'binnen' => ['name' => 'Binnenschiff', 'icon' => 'barge'],
        'luft' => ['name' => 'Luft', 'icon' => 'plane'],
    ],

    // IMF PortWatch, Schicht Daily_Ports_Data: PortWatch-Kennung => Name (Anzeige)
    'ports' => [
        'port1114' => 'Rotterdam', 'port57' => 'Antwerpen', 'port446' => 'Hamburg', 'port168' => 'Bremerhaven', 'port592' => 'Koper',
        'port1318' => 'Triest', 'port387' => 'Genua', 'port260' => 'Constanța', 'port908' => 'Piräus', 'port1348' => 'Valencia',
    ],

    // Flughafenwetter (METAR) an den wichtigsten Frachtdrehkreuzen der Region: ICAO => [Name, Breite, Länge]
    'airports' => [
        'EDDF' => ['Frankfurt', 50.03, 8.57], 'EHAM' => ['Amsterdam', 52.31, 4.76], 'LFPG' => ['Paris CDG', 49.01, 2.55], 'EBLG' => ['Lüttich', 50.64, 5.44], 'ELLX' => ['Luxemburg', 49.63, 6.20],
        'EDDK' => ['Köln/Bonn', 50.87, 7.14], 'EDDM' => ['München', 48.35, 11.79], 'LOWW' => ['Wien', 48.11, 16.57], 'LSZH' => ['Zürich', 47.46, 8.55], 'LIMC' => ['Mailand Malpensa', 45.63, 8.72],
    ],

    // Lage der Häfen auf der Karte [Breite, Länge] (Angaben der PortWatch-Hafenliste)
    'port_coords' => [
        'port1114' => [51.92, 4.22], 'port57' => [51.28, 4.32], 'port446' => [53.52, 9.96], 'port168' => [53.55, 8.56], 'port592' => [45.56, 13.75],
        'port1318' => [45.62, 13.79], 'port387' => [44.41, 8.86], 'port260' => [44.13, 28.65], 'port908' => [37.95, 23.60], 'port1348' => [39.44, -0.32],
    ],

    // PEGELONLINE (WSV): Gewässer => Pegel (Kurzname laut Schnittstelle) => [Anzeigename, bewertet (true) oder nur angezeigt, optional Breite, Länge für die Karte]
    // Rhein: Bewertung gegen den gleichwertigen Wasserstand (GlW) des Pegels. Donau: Einstufung der Verwaltung (niedrig/normal/hoch);
    // die österreichischen Pegel (via donau) haben keine Einstufung → nur Anzeige, nie bewertet.
    'gauges' => [
        'RHEIN' => ['KAUB' => ['Kaub', true], 'KÖLN' => ['Köln', true], 'DUISBURG-RUHRORT' => ['Duisburg-Ruhrort', true], 'MAXAU' => ['Maxau', true], 'EMMERICH' => ['Emmerich', true]],
        'DONAU' => [
            'PASSAU DONAU' => ['Passau', true], 'REGENSBURG EISERNE BRÜCKE' => ['Regensburg', true], 'VILSHOFEN' => ['Vilshofen', true], 'DEGGENDORF' => ['Deggendorf', true],
            'KORNEUBURG' => ['Korneuburg (AT)', false, 48.35, 16.33], 'GREIN' => ['Grein (AT)', false, 48.23, 14.86], 'DÜRNSTEIN' => ['Dürnstein (AT)', false, 48.39, 15.52], 'MAUTHAUSEN' => ['Mauthausen (AT)', false, 48.24, 14.50],
        ],
    ],

    // Autobahn GmbH: Fernstraßen mit hohem Güterverkehr
    'roads' => ['A1', 'A2', 'A3', 'A5', 'A6', 'A7', 'A8', 'A9', 'A45', 'A61', 'A93', 'A99'],

    // Excel-/CSV-Import der Strecken: Grenzen (Datei höchstens 2 MB).
    'import' => ['max_kb' => 2048, 'max_rows' => 200, 'max_routes' => 200],
];
