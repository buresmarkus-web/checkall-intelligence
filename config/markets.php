<?php

/*
 * Marktprofile („Brille“): für welches Land wird gerechnet und angezeigt. Gilt für alle Radare.
 * Neues Land = neuer Eintrag. Was es für ein Land nicht gibt, steht unter 'unavailable' mit Grund – es wird dann „Datenlücke“ gezeigt, nie ein Ersatzwert.
 * Der Markt bestimmt: Bezugsort für Entfernungen, Währung, nationale Datenquellen, Sortennamen (Sprachvariante).
 */
return [
    'default' => 'AT',

    'markets' => [
        'AT' => [
            'name' => 'Österreich', 'short' => 'AT', 'flag' => '🇦🇹', 'currency' => 'EUR',
            'origin' => ['label' => 'Wien', 'lat' => 48.2082, 'lon' => 16.3738],
            'domestic' => true,                 // heimischer Anbau (Stammdaten region_at) hinterlegt
            'brenner' => true,                  // Italien-Importe fahren über den Brenner
            'eurostat_geo' => 'AT', 'comext_reporter' => 'AT', 'imports_source' => 'comext_imports', 'crops_geo' => 'AT',
            'power' => ['source' => 'awattar', 'subject' => 'AT'],
            'diesel_column' => 'AT',
            'wholesale_source' => 'ama',
            'unavailable' => [],
        ],
        'DE' => [
            'name' => 'Deutschland', 'short' => 'DE', 'flag' => '🇩🇪', 'currency' => 'EUR',
            'origin' => ['label' => 'Frankfurt am Main', 'lat' => 50.1109, 'lon' => 8.6821],
            'domestic' => true,                 // Anbauregionen je Sorte in anbau_markt.json (Entwurf)
            'brenner' => true,                  // Italien-Importe nach Deutschland fahren ebenfalls über den Brenner
            'eurostat_geo' => 'DE', 'comext_reporter' => 'DE', 'imports_source' => 'comext_imports', 'crops_geo' => 'DE',
            'power' => ['source' => 'energy_charts', 'subject' => 'DE', 'zone' => 'DE-LU'],
            'diesel_column' => 'DE',
            'wholesale_source' => 'ble',
            'unavailable' => [],
        ],
        'CH' => [
            'name' => 'Schweiz', 'short' => 'CH', 'flag' => '🇨🇭', 'currency' => 'CHF',
            'origin' => ['label' => 'Zürich', 'lat' => 47.3769, 'lon' => 8.5417],
            'domestic' => true,                 // Anbauregionen je Sorte in anbau_markt.json (Entwurf)
            'brenner' => false,                 // Schweiz: Gotthard, keine Brenner-Regel
            'eurostat_geo' => 'CH', 'comext_reporter' => null, 'imports_source' => 'ch_imports', 'crops_geo' => 'CH',
            'power' => ['source' => 'energy_charts', 'subject' => 'CH', 'zone' => 'CH'],
            'diesel_column' => null,
            'wholesale_source' => null,
            'unavailable' => [
                'diesel' => 'Dieselpreis für die Schweiz noch nicht angebunden (nicht im EU-Bulletin)',
            ],
        ],
    ],
];
