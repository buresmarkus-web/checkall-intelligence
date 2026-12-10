<?php

/*
 * FreshRadar KI-Einschätzung: je Warengruppe drei Funktionen – Achtung, Ausblick, Nachrichten.
 * Regeln: KI nur mit Beleg (im Code geprüft), nie im Score, Tagesbudget mit automatischer Abschaltung.
 */
return [
    // Modell: bewusst Sonnet (Kostenvorgabe des Auftraggebers aus dem Altsystem). Opus: 'claude-opus-5-5' (doppelter Preis).
    'model' => 'claude-sonnet-5-5',

    // Harte Tagesgrenzen in Euro (Entscheidung des Auftraggebers 06.12.2026, erweitert für Energie und Rohstoffe): je Bereich 2 €, zusammen höchstens 10 € (Logistik und Lieferanten ergänzt).
    // Ist die Grenze erreicht, laufen für diesen Bereich keine KI-Anfragen mehr bis zum nächsten Tag.
    'daily_budget_eur' => 10.0,
    'radars' => [
        'fresh' => ['name' => 'Obst & Gemüse', 'budget_eur' => 2.0],
        'energy' => ['name' => 'Energie', 'budget_eur' => 2.0],
        'commodity' => ['name' => 'Rohstoffe', 'budget_eur' => 2.0],
        'logistics' => ['name' => 'Logistik', 'budget_eur' => 2.0],
        'supplier' => ['name' => 'Lieferanten', 'budget_eur' => 2.0],
    ],

    // Übersetzung der Kundenseiten ins Englische (nur Anzeige; übersetzt wird gespeichert, jeder Text höchstens einmal).
    // Eigenes Tagesbudget mit automatischer Abschaltung: danach bleibt ein noch nicht übersetzter Text deutsch (nie ein falscher Text).
    'translation' => ['model' => 'claude-haiku-5-5', 'daily_budget_eur' => 1.0, 'batch' => 50, 'max_new_per_request' => 150, 'max_tokens' => 8000],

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

    // Energie: je Markt Achtung und Ausblick aus den Messwerten (nur für Märkte, die ein Kunde nutzt – Österreich immer), dazu einmal DACH-weite Nachrichten.
    // 'radar' fehlt = fresh. 'functions' fehlt = alle drei. 'min_hours' überschreibt den Mindestabstand je Funktion.
    'energy_groups' => [
        'energie_at' => ['name' => 'Energie – Österreich', 'radar' => 'energy', 'market' => 'AT', 'functions' => ['achtung', 'ausblick'], 'min_hours' => ['ausblick' => 48]],
        'energie_de' => ['name' => 'Energie – Deutschland', 'radar' => 'energy', 'market' => 'DE', 'functions' => ['achtung', 'ausblick'], 'min_hours' => ['ausblick' => 48]],
        'energie_ch' => ['name' => 'Energie – Schweiz', 'radar' => 'energy', 'market' => 'CH', 'functions' => ['achtung', 'ausblick'], 'min_hours' => ['ausblick' => 48]],
        'energie_news' => ['name' => 'Energie – Nachrichten (DACH und Europa)', 'radar' => 'energy', 'functions' => ['nachrichten']],
    ],

    // Rohstoffe: Weltmarktpreise sind für alle Märkte gleich – deshalb EINE Gruppe (Preise in US-Dollar, Währungseffekt allgemein) statt je Markt; das spart Kosten.
    'commodity_groups' => [
        'rohstoffe' => ['name' => 'Rohstoffe', 'radar' => 'commodity'],
    ],

    // Logistik: Verkehrslage ist europaweit; EINE Gruppe (Markt Österreich als Bezug, Diesel im Fakt) statt je Markt – spart Kosten.
    'logistics_groups' => [
        'logistik' => ['name' => 'Logistik', 'radar' => 'logistics'],
    ],

    // Lieferanten: EINE Gruppe über die Lieferländer aller Konten – ohne Namen der Lieferanten oder Kunden (nur Länder und ihre Lage).
    'supplier_groups' => [
        'lieferanten' => ['name' => 'Lieferanten', 'radar' => 'supplier'],
    ],

    'functions' => [
        'achtung' => ['label' => 'Achtung', 'effort' => 'low', 'min_hours' => 20, 'max_tokens' => 8000, 'max_items' => 5],
        'ausblick' => ['label' => 'Ausblick', 'effort' => 'medium', 'min_hours' => 72, 'max_tokens' => 10000, 'max_items' => 4],
        'nachrichten' => ['label' => 'Nachrichten', 'effort' => 'medium', 'min_hours' => 20, 'max_tokens' => 12000, 'max_items' => 5, 'max_uses' => 3],
    ],

    // Websuche-Werkzeug je Bereich. „20260318“ filtert die Treffer per Code-Schritt (dynamische Filterung) – genauer, aber teurer und bei den Rohstoff-Nachrichten
    // ohne Treffer abgebrochen (Ablauf: server_tool_use → code_execution_tool_result → leere Liste). „20250305“ ist die einfache Websuche.
    'web_search' => ['default' => 'web_search_20260318', 'commodity' => 'web_search_20250305'],

    'max_continuations' => 4,   // pause_turn bei langen Suchläufen
    'dedupe_days' => 7,         // bereits gezeigte Quellen nicht wiederholen
];
