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
    ],
];
