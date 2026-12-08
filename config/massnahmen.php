<?php

/**
 * Vorgeschlagene Maßnahmen für Energie und Rohstoffe (regelbasiert, versioniert). Gewählt wird nach Handlung (Lage × Wichtigkeit) und – bei Rohstoffen – Anfälligkeit.
 * Die Vorschläge sind allgemeine Orientierung, keine Prognose und keine Beratung; der Kunde entscheidet und legt Maßnahmen selbst an.
 * Änderungen: Version erhöhen und im docs/CHANGELOG.md festhalten.
 */
return [
    'version' => '1.0.0',
    'urgencies' => ['now', 'high'],   // ab dieser Handlung werden Vorschläge gezeigt

    'energy' => [
        'strom' => [
            'now' => ['Strombezug und Vertragsbedingungen prüfen: Fixpreis oder Preisobergrenze anfragen', 'Verbrauchsspitzen nach Möglichkeit verschieben', 'Eigenerzeugung und Notfallplanung prüfen'],
            'high' => ['Angebote für Strom einholen und vergleichen', 'Lastverschiebung und Verbrauchsspitzen prüfen'],
        ],
        'gas' => [
            'now' => ['Gasverträge, Laufzeiten und Preisbindung prüfen', 'Alternativen zum Gasbezug prüfen (z. B. Umschaltbetrieb)', 'Bedarf der nächsten Wochen abschätzen und mit dem Lieferanten abstimmen'],
            'high' => ['Angebote für Gas einholen und vergleichen', 'Vertragslaufzeiten und Preisbindung prüfen'],
        ],
        'oel' => [
            'now' => ['Liefer- und Tankverträge prüfen; Mengen nur vorziehen, wenn es wirtschaftlich ist', 'Touren und Treibstoffverbrauch prüfen'],
            'high' => ['Treibstoffpreise und Lieferanten vergleichen', 'Touren und Verbrauch prüfen'],
        ],
    ],

    'commodity' => [
        'default' => [
            'now' => ['Bestand und Reichweite prüfen', 'Preisbindung oder Festpreis beim Lieferanten anfragen', 'Alternativlieferant oder Ersatzmaterial prüfen'],
            'high' => ['Einkaufsmengen und Liefertermine prüfen', 'Angebote vergleichen'],
        ],
        // zusätzlich bei hoher Anfälligkeit (Lieferländer stark konzentriert)
        'vulnerable' => ['Lieferanten aus weiteren Ländern prüfen, um die Abhängigkeit von einem Land zu verringern'],
    ],
];
