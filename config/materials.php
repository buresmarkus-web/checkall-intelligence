<?php

/*
 * Industriematerialien (Erweiterung des Rohstoff-Radars): Materialgruppen = Branchen der amtlichen Erzeugerpreis-Statistik (NACE, 2-stellig),
 * weil diese für Österreich, Deutschland UND die Schweiz einheitlich vorliegen. Index 2021 = 100, monatlich, etwa 1 Monat Verzug.
 */
return [
    'items' => [
        'metalle' => ['name' => 'Metalle (Stahl, Nichteisen)', 'nace' => 'C24'],
        'metallwaren' => ['name' => 'Metallerzeugnisse', 'nace' => 'C25'],
        'kunststoff' => ['name' => 'Gummi- und Kunststoffwaren', 'nace' => 'C22'],
        'chemie' => ['name' => 'Chemie', 'nace' => 'C20'],
        'baustoffe' => ['name' => 'Glas, Keramik, Zement, Beton', 'nace' => 'C23'],
        'papier' => ['name' => 'Papier und Pappe', 'nace' => 'C17'],
        'holz' => ['name' => 'Holz und Holzwaren', 'nace' => 'C16'],
        'elektronik' => ['name' => 'Computer und Elektronik', 'nace' => 'C26'],
        'elektro' => ['name' => 'Elektrische Ausrüstung', 'nace' => 'C27'],
        'maschinen' => ['name' => 'Maschinen', 'nace' => 'C28'],
    ],
];
