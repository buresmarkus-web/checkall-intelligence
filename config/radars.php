<?php

/*
 * Radar-Registry: jede Kategorie ist ein Eintrag. Kacheln, Icons und Navigation
 * des Portals werden daraus erzeugt. Status: available | beta | planned.
 * Neue Kategorie = neuer Eintrag + Icon unter resources/views/icons/<icon>.blade.php.
 *
 * Stand 11.12.2026: Die früher geplanten Kacheln „Industriematerialien“, „Geopolitische Risiken“ und „Marktentwicklungen“ sind keine eigenen Radare mehr –
 * Industriematerialien = Reiter „Materialien“ im Rohstoff-Radar, Geopolitik = „Länder“ im Lieferanten-Radar, Marktentwicklungen = Block „Wirtschaftslage“ auf der Startseite.
 */
return [
    ['key' => 'fresh',     'slug' => 'obst-gemuese', 'home' => 'app.today', 'name' => 'FreshRadar',     'subtitle' => 'Obst & Gemüse',          'status' => 'available', 'icon' => 'fresh',     'from' => '#6BE06F', 'to' => '#26B24A'],
    ['key' => 'commodity', 'slug' => 'rohstoffe', 'home' => 'commodity.today', 'name' => 'CommodityRadar', 'subtitle' => 'Rohstoffe',              'status' => 'beta',   'icon' => 'commodity', 'from' => '#E3B26E', 'to' => '#B07A32'],
    ['key' => 'energy',    'slug' => 'energie', 'home' => 'energy.today', 'name' => 'EnergyRadar',    'subtitle' => 'Energie',                'status' => 'beta',   'icon' => 'energy',    'from' => '#FFB347', 'to' => '#FF7A14'],
    ['key' => 'logistics', 'slug' => 'logistik', 'home' => 'logistics.today', 'name' => 'LogisticsRadar', 'subtitle' => 'Logistik',               'status' => 'beta',   'icon' => 'logistics', 'from' => '#5AC8FA', 'to' => '#0A84FF'],
    ['key' => 'supplier',  'slug' => 'lieferanten', 'home' => 'supplier.today', 'name' => 'SupplierRadar',  'subtitle' => 'Lieferantenrisiken',     'status' => 'beta',   'icon' => 'supplier',  'from' => '#9C9BF5', 'to' => '#5856D6'],
];
