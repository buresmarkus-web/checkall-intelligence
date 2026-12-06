<?php

/*
 * FreshRadar – Quellenregister. Jede Quelle hat Takt, Rolle und Lizenzhinweis.
 * Rolle: score (fließt in die Risikoberechnung) | reference (nur Anzeige) | forecast (Prognose, nicht im Score).
 * Neue Quelle = Eintrag hier + Collector-Klasse (Interface Collector).
 */
return [
    // API-Zugänge Dritter. Eintragen im Admin (Datenquellen → Zugang eintragen); 'config' = Rückfall aus der .env.
    'credentials' => [
        'eppo' => ['label' => 'EPPO API-Key', 'config' => 'services.eppo.key'],
        'asfinag' => ['label' => 'ASFINAG persönlicher Link', 'config' => 'services.asfinag.url'],
    ],

    'sources' => [
        'gdacs' => [
            'website' => 'https://www.gdacs.org',
            'name' => 'GDACS – Globale Ereignisse',
            'provider' => 'EU / UN',
            'role' => 'score',
            'cadence_minutes' => 60,
            'url' => 'https://www.gdacs.org/gdacsapi/api/events/geteventlist/SEARCH',
            'license' => 'Frei nutzbar mit Quellenangabe (Bedingungen auf gdacs.org vor Livebetrieb prüfen).',
            'collector' => \App\Modules\FreshRadar\Collectors\GdacsCollector::class,
        ],
        'meteoalarm' => [
            'website' => 'https://meteoalarm.org',
            'name' => 'MeteoAlarm – Wetterwarnungen Europa',
            'provider' => 'EUMETNET',
            'role' => 'score',
            'cadence_minutes' => 60,
            'url' => 'https://feeds.meteoalarm.org/api/v1/warnings',
            // Länder mit Feed (ISO2 => Feed-Name). Länder ohne Feed gelten als „nicht abgedeckt“, nie als „keine Warnung“.
            'countries' => [
                'AT' => 'austria', 'IT' => 'italy', 'ES' => 'spain', 'NL' => 'netherlands', 'FR' => 'france',
                'DE' => 'germany', 'BE' => 'belgium', 'GR' => 'greece', 'RS' => 'serbia', 'HU' => 'hungary',
                'PL' => 'poland', 'PT' => 'portugal', 'CH' => 'switzerland', 'SI' => 'slovenia', 'HR' => 'croatia',
                'CZ' => 'czechia', 'SK' => 'slovakia', 'RO' => 'romania', 'BG' => 'bulgaria',
            ],
            'license' => 'Offene Warndaten der nationalen Wetterdienste; Nutzungsbedingungen vor Livebetrieb prüfen.',
            'collector' => \App\Modules\FreshRadar\Collectors\MeteoAlarmCollector::class,
        ],
        'fx' => [
            'website' => 'https://frankfurter.dev',
            'name' => 'Wechselkurse (EZB-Referenzkurse)',
            'provider' => 'Frankfurter / EZB',
            'role' => 'score',
            'cadence_minutes' => 360,
            'url' => 'https://api.frankfurter.dev/v1',
            'license' => 'Frei nutzbar; EZB-Referenzkurse (Tageswerte).',
            'collector' => \App\Modules\FreshRadar\Collectors\FrankfurterCollector::class,
        ],
        'awattar' => [
            'website' => 'https://www.awattar.at/services/api',
            'name' => 'Strompreis Österreich (Day-Ahead)',
            'provider' => 'aWATTar / EPEX Spot',
            'role' => 'score',
            'cadence_minutes' => 360,
            'url' => 'https://api.awattar.at/v1/marketdata',
            'license' => 'Öffentliche API; Nutzungsbedingungen von awattar.at vor Livebetrieb prüfen.',
            'collector' => \App\Modules\FreshRadar\Collectors\AwattarCollector::class,
        ],
        'comext_imports' => [
            'website' => 'https://ec.europa.eu/eurostat/web/international-trade-in-goods',
            'name' => 'Eurostat Comext – Importe nach Herkunftsland',
            'provider' => 'Eurostat',
            'role' => 'score',
            'cadence_minutes' => 1440,
            'url' => 'https://ec.europa.eu/eurostat/api/comext/dissemination/statistics/1.0/data/DS-045409',
            'license' => 'Eurostat-Daten: frei nutzbar mit Quellenangabe.',
            'collector' => \App\Modules\FreshRadar\Collectors\ComextImportsCollector::class,
        ],
        'hicp' => [
            'website' => 'https://ec.europa.eu/eurostat/databrowser/product/view/prc_hicp_minr',
            'name' => 'Eurostat HICP – Preisindex Obst/Gemüse',
            'provider' => 'Eurostat',
            'role' => 'score',
            'cadence_minutes' => 1440,
            'url' => 'https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/prc_hicp_minr',
            'license' => 'Eurostat-Daten: frei nutzbar mit Quellenangabe.',
            'collector' => \App\Modules\FreshRadar\Collectors\HicpCollector::class,
        ],
        'apro_crops' => [
            'website' => 'https://ec.europa.eu/eurostat/databrowser/product/view/apro_cpsh1',
            'name' => 'Eurostat Agrarproduktion – AT-Erntemenge',
            'provider' => 'Eurostat',
            'role' => 'reference',
            'cadence_minutes' => 1440,
            'url' => 'https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/apro_cpsh1',
            'license' => 'Eurostat-Daten: frei nutzbar mit Quellenangabe.',
            'collector' => \App\Modules\FreshRadar\Collectors\CropProductionCollector::class,
        ],
        // Noch nicht verbundene Quellen: erscheinen im Admin mit Grund und Anleitung (kein Collector = nicht abrufbar).
        'eppo' => [
            'name' => 'EPPO Global Database – Pflanzenschutz',
            'provider' => 'EPPO',
            'role' => 'score',
            'cadence_minutes' => 10080,
            'website' => 'https://data.eppo.int',
            'license' => 'Kostenloser API-Key nach Registrierung.',
            'credential' => 'eppo',
            'not_connected' => 'Collector noch nicht gebaut. Benötigt einen kostenlosen API-Key.',
            'howto' => 'Registrieren auf data.eppo.int, dann hier in der Zeile „Zugang eintragen“ den Key einfügen.',
        ],
        'asfinag' => [
            'name' => 'ASFINAG SRTI – Verkehr/Transit',
            'provider' => 'ASFINAG',
            'role' => 'reference',
            'cadence_minutes' => 60,
            'website' => 'https://www.opendata.asfinag.at',
            'license' => 'Kostenlos nach Registrierung, persönlicher Zugangslink.',
            'credential' => 'asfinag',
            'not_connected' => 'Registrierung nötig, persönlicher Zugangslink liegt nicht vor.',
            'howto' => 'Registrieren auf opendata.asfinag.at, dann hier in der Zeile „Zugang eintragen“ den persönlichen Link einfügen (wie ein Passwort behandeln).',
        ],
        'statistik_trade' => [
            'name' => 'Statistik Austria – Außenhandel',
            'provider' => 'Statistik Austria',
            'role' => 'reference',
            'cadence_minutes' => 1440,
            'website' => 'https://data.statistik.gv.at',
            'license' => 'Open Data.',
            'not_connected' => 'Datenlücke: nur Jahreswerte bis 2024 verfügbar, nicht aktuell.',
            'howto' => 'Kein Zugang möglich. Eurostat Comext liefert die aktuellen Importe stattdessen.',
        ],
        'copernicus_edo' => [
            'name' => 'Copernicus EDO – Agrardürre',
            'provider' => 'Copernicus',
            'role' => 'reference',
            'cadence_minutes' => 1440,
            'website' => 'https://drought.emergency.copernicus.eu',
            'license' => 'Offene Daten.',
            'not_connected' => 'Datenlücke: Kartenebene ist laut Capabilities nicht punktabfragbar.',
            'howto' => 'Kein Zugang möglich. Als Ersatz wird Bodenfeuchte über Open-Meteo geprüft (offene Entscheidung).',
        ],
    ],
];
