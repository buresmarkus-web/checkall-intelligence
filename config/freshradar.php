<?php

/*
 * FreshRadar – Quellenregister. Jede Quelle hat Takt, Rolle und Lizenzhinweis.
 * Rolle: score (fließt in die Risikoberechnung) | reference (nur Anzeige) | forecast (Prognose, nicht im Score).
 * Neue Quelle = Eintrag hier + Collector-Klasse (Interface Collector).
 */
return [
    'sources' => [
        'gdacs' => [
            'name' => 'GDACS – Globale Ereignisse',
            'provider' => 'EU / UN',
            'role' => 'score',
            'cadence_minutes' => 60,
            'url' => 'https://www.gdacs.org/gdacsapi/api/events/geteventlist/SEARCH',
            'license' => 'Frei nutzbar mit Quellenangabe (Bedingungen auf gdacs.org vor Livebetrieb prüfen).',
            'collector' => \App\Modules\FreshRadar\Collectors\GdacsCollector::class,
        ],
        'meteoalarm' => [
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
            'name' => 'Wechselkurse (EZB-Referenzkurse)',
            'provider' => 'Frankfurter / EZB',
            'role' => 'score',
            'cadence_minutes' => 360,
            'url' => 'https://api.frankfurter.dev/v1',
            'license' => 'Frei nutzbar; EZB-Referenzkurse (Tageswerte).',
            'collector' => \App\Modules\FreshRadar\Collectors\FrankfurterCollector::class,
        ],
        'awattar' => [
            'name' => 'Strompreis Österreich (Day-Ahead)',
            'provider' => 'aWATTar / EPEX Spot',
            'role' => 'score',
            'cadence_minutes' => 360,
            'url' => 'https://api.awattar.at/v1/marketdata',
            'license' => 'Öffentliche API; Nutzungsbedingungen von awattar.at vor Livebetrieb prüfen.',
            'collector' => \App\Modules\FreshRadar\Collectors\AwattarCollector::class,
        ],
    ],
];
