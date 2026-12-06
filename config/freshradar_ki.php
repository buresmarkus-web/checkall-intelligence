<?php

/*
 * FreshRadar KI-Einschätzung: je Warengruppe drei Funktionen – Achtung, Ausblick, Nachrichten.
 * Regeln: KI nur mit Beleg (im Code geprüft), nie im Score, Tagesbudget mit automatischer Abschaltung.
 */
return [
    // Modell: bewusst Sonnet (Kostenvorgabe des Auftraggebers aus dem Altsystem). Opus: 'claude-opus-5-5' (doppelter Preis).
    'model' => 'claude-sonnet-5-5',

    // Harte Tagesgrenze in Euro (Entscheidung des Auftraggebers 06.12.2026). Danach laufen keine KI-Anfragen mehr bis zum nächsten Tag.
    'daily_budget_eur' => 2.0,

    // Preise je Million Token in USD (Anthropic-Preisliste, Sonnet 5.5) und je Websuche. Die Websuche ist eine ANNAHME
    // (10 USD je 1.000 Suchen) und vom Auftraggeber mit der aktuellen Preisliste abzugleichen. Bei Änderung des Modells anpassen.
    'prices_usd' => ['input_per_mtok' => 2.0, 'output_per_mtok' => 10.0, 'web_search_each' => 0.01],

    // Umrechnung USD → EUR aus den EZB-Kursen der Datenquelle „Wechselkurse“; fehlt sie, wird 1 USD = 1 EUR gerechnet (zu hoch, also vorsichtig).

    // Sechs Hauptgruppen über die Familien der Stammdaten.
    'groups' => [
        'obst_heimisch' => ['name' => 'Kern-, Stein-Obst und Trauben', 'families' => ['Kernobst', 'Steinobst', 'Trauben']],
        'suedfruechte' => ['name' => 'Zitrus und Südfrüchte', 'families' => ['Zitrus', 'Exotik & Melonen']],
        'beeren' => ['name' => 'Beeren', 'families' => ['Beeren']],
        'frucht_kohl' => ['name' => 'Frucht- und Kohlgemüse', 'families' => ['Fruchtgemüse', 'Kohlgemüse']],
        'wurzel_blatt' => ['name' => 'Wurzel-, Knollen- und Blattgemüse', 'families' => ['Wurzel- & Knollengemüse', 'Blattgemüse']],
        'sonstiges' => ['name' => 'Sonstiges (Spargel, Fisolen, Nüsse, Rhabarber …)', 'families' => ['Sonstiges Gemüse', 'Nüsse', 'Sonstiges Obst']],
    ],

    'functions' => [
        'achtung' => ['label' => 'Achtung', 'effort' => 'low', 'min_hours' => 20, 'max_tokens' => 8000, 'max_items' => 5],
        'ausblick' => ['label' => 'Ausblick', 'effort' => 'medium', 'min_hours' => 72, 'max_tokens' => 10000, 'max_items' => 4],
        'nachrichten' => ['label' => 'Nachrichten', 'effort' => 'medium', 'min_hours' => 20, 'max_tokens' => 12000, 'max_items' => 5, 'max_uses' => 3],
    ],

    'max_continuations' => 4,   // pause_turn bei langen Suchläufen
    'dedupe_days' => 7,         // bereits gezeigte Quellen nicht wiederholen
];
