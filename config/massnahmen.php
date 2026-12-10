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

    // Logistik: nach Verkehrsträger (Fallback 'default'); bei eigenen Strecken zusätzlich 'route'
    'logistics' => [
        'default' => [
            'now' => ['Betroffene Lieferungen und Termine prüfen und Kunden früh informieren', 'Alternative Route oder anderen Verkehrsträger prüfen', 'Puffer in Lieferzeiten einplanen'],
            'high' => ['Wichtige Sendungen der nächsten Tage auf Verzug prüfen', 'Ausweichmöglichkeiten bereithalten'],
        ],
        // Fällt ein Knoten aus (Wenn-dann-Szenario): allgemeine Prüfpunkte, keine Prognose
        'szenario' => [
            'Prüfen, welche laufenden Sendungen und Termine über diesen Knoten gehen',
            'Mit Spediteur oder Reederei klären, welche Ausweichwege es gibt und wie lange sie dauern',
            'Puffer in den Lieferzeiten und beim Lagerbestand für die betroffenen Strecken prüfen',
        ],
        'see' => [
            'now' => ['Buchungen und Abfahrten der nächsten Wochen prüfen; mit dem Spediteur Alternativen (anderer Hafen, andere Route) besprechen', 'Lagerbestand und Lieferzeiten gegenrechnen'],
            'high' => ['Laufzeiten und Umschlag bei Spediteur oder Reederei erfragen', 'Mehr Puffer bei Seefracht einplanen'],
        ],
        'binnen' => [
            'now' => ['Beladung an den Wasserstand anpassen oder auf Schiene/Straße ausweichen', 'Mit der Reederei Abfahrten und Teilladungen klären'],
            'high' => ['Pegelentwicklung beobachten und Ladung planen', 'Alternativen zur Binnenschifffahrt bereithalten'],
        ],
        'strasse' => [
            'now' => ['Touren neu planen und Umleitungen prüfen', 'Lieferfenster mit Empfängern abstimmen'],
            'high' => ['Touren auf Sperren und Baustellen prüfen', 'Lieferfenster großzügiger planen'],
        ],
        'luft' => [
            'now' => ['Eilige Luftfracht auf Verzug prüfen; Alternativen (Ausweichflughafen, Straße) klären'],
            'high' => ['Sendungen über betroffene Flughäfen beobachten'],
        ],
    ],

    // Lieferanten: nach Handlung; ohne Ersatzlieferant zusätzlich 'ohne_ersatz'
    'supplier' => [
        'now' => ['Mit dem Lieferanten Kontakt aufnehmen: Lage vor Ort und Lieferfähigkeit der nächsten Wochen klären', 'Offene Bestellungen und Lagerbestand der betroffenen Ware prüfen'],
        'high' => ['Offene Bestellungen und Liefertermine beim Lieferanten im Blick behalten', 'Lagerreichweite der betroffenen Ware prüfen'],
        'szenario' => ['Prüfen, welche offenen Bestellungen und Liefertermine bei Lieferanten in diesem Land liegen', 'Lagerreichweite der betroffenen Waren prüfen', 'Klären, ob ein Ersatzlieferant in einem anderen Land kurzfristig liefern könnte'],
        'ohne_ersatz' => ['Einen Ersatzlieferanten in einem anderen Land prüfen, solange noch keiner hinterlegt ist'],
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
