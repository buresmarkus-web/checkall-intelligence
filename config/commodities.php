<?php

/*
 * CommodityRadar: Rohstoffe (Weltbank „Pink Sheet“, Monatspreise in US-Dollar).
 * 'series' = Spaltenüberschrift in der Excel-Datei (Kleinschreibung, ohne „**“); Energie (Rohöl, Erdgas, Kohle) gehört zum EnergyRadar.
 * 'per' = Mengeneinheit der Quelle: t | kg | oz | m3 | dmtu | platte (Cent je Platte).
 */
return [
    'groups' => [
        'metalle' => 'Metalle',
        'edelmetalle' => 'Edelmetalle',
        'landwirtschaft' => 'Landwirtschaft & Lebensmittel',
        'duenger' => 'Düngemittel',
        'holz' => 'Holz & Naturfasern',
    ],

    // Indizes der Weltbank (2010 = 100), Spaltenüberschrift der Indexliste → Gruppe
    'indices' => [
        'metalle' => ['label' => 'Metalle', 'series' => 'base metals (ex. iron ore)'],
        'edelmetalle' => ['label' => 'Edelmetalle', 'series' => 'precious metals'],
        'landwirtschaft' => ['label' => 'Landwirtschaft', 'series' => 'agriculture'],
        'duenger' => ['label' => 'Dünger', 'series' => 'fertilizers'],
        'holz' => ['label' => 'Holz', 'series' => 'timber'],
    ],

    'items' => [
        // Metalle
        'kupfer' => ['name' => 'Kupfer', 'group' => 'metalle', 'series' => 'copper', 'per' => 't', 'hs' => ['7403']],
        'aluminium' => ['name' => 'Aluminium', 'group' => 'metalle', 'series' => 'aluminum', 'per' => 't', 'hs' => ['7601']],
        'nickel' => ['name' => 'Nickel', 'group' => 'metalle', 'series' => 'nickel', 'per' => 't', 'hs' => ['7502']],
        'zink' => ['name' => 'Zink', 'group' => 'metalle', 'series' => 'zinc', 'per' => 't', 'hs' => ['7901']],
        'zinn' => ['name' => 'Zinn', 'group' => 'metalle', 'series' => 'tin', 'per' => 't', 'hs' => ['8001']],
        'blei' => ['name' => 'Blei', 'group' => 'metalle', 'series' => 'lead', 'per' => 't', 'hs' => ['7801']],
        'eisenerz' => ['name' => 'Eisenerz', 'group' => 'metalle', 'series' => 'iron ore, cfr spot', 'per' => 'dmtu', 'hs' => ['2601']],
        // Edelmetalle
        'gold' => ['name' => 'Gold', 'group' => 'edelmetalle', 'series' => 'gold', 'per' => 'oz', 'hs' => ['7108']],
        'silber' => ['name' => 'Silber', 'group' => 'edelmetalle', 'series' => 'silver', 'per' => 'oz', 'hs' => ['7106']],
        'platin' => ['name' => 'Platin', 'group' => 'edelmetalle', 'series' => 'platinum', 'per' => 'oz', 'hs' => ['7110']],
        // Landwirtschaft und Lebensmittelrohstoffe
        'weizen' => ['name' => 'Weizen (USA, weich)', 'group' => 'landwirtschaft', 'series' => 'wheat, us srw', 'per' => 't', 'hs' => ['1001']],
        'weizen_hart' => ['name' => 'Weizen (USA, hart)', 'group' => 'landwirtschaft', 'series' => 'wheat, us hrw', 'per' => 't', 'hs' => ['1001']],
        'mais' => ['name' => 'Mais', 'group' => 'landwirtschaft', 'series' => 'maize', 'per' => 't', 'hs' => ['1005']],
        'gerste' => ['name' => 'Gerste', 'group' => 'landwirtschaft', 'series' => 'barley', 'per' => 't', 'hs' => ['1003']],
        'reis' => ['name' => 'Reis (Thailand, 5 %)', 'group' => 'landwirtschaft', 'series' => 'rice, thai 5%', 'per' => 't', 'hs' => ['1006']],
        'sojabohnen' => ['name' => 'Sojabohnen', 'group' => 'landwirtschaft', 'series' => 'soybeans', 'per' => 't', 'hs' => ['1201']],
        'sojaoel' => ['name' => 'Sojaöl', 'group' => 'landwirtschaft', 'series' => 'soybean oil', 'per' => 't', 'hs' => ['1507']],
        'sojaschrot' => ['name' => 'Sojaschrot', 'group' => 'landwirtschaft', 'series' => 'soybean meal', 'per' => 't', 'hs' => ['2304']],
        'palmoel' => ['name' => 'Palmöl', 'group' => 'landwirtschaft', 'series' => 'palm oil', 'per' => 't', 'hs' => ['1511']],
        'rapsoel' => ['name' => 'Rapsöl', 'group' => 'landwirtschaft', 'series' => 'rapeseed oil', 'per' => 't', 'hs' => ['1514']],
        'sonnenblumenoel' => ['name' => 'Sonnenblumenöl', 'group' => 'landwirtschaft', 'series' => 'sunflower oil', 'per' => 't', 'hs' => ['1512']],
        'kokosoel' => ['name' => 'Kokosöl', 'group' => 'landwirtschaft', 'series' => 'coconut oil', 'per' => 't', 'hs' => ['1513']],
        'zucker' => ['name' => 'Zucker (Welt)', 'group' => 'landwirtschaft', 'series' => 'sugar, world', 'per' => 'kg', 'hs' => ['1701']],
        'kaffee' => ['name' => 'Kaffee (Arabica)', 'group' => 'landwirtschaft', 'series' => 'coffee, arabica', 'per' => 'kg', 'hs' => ['0901']],
        'kaffee_robusta' => ['name' => 'Kaffee (Robusta)', 'group' => 'landwirtschaft', 'series' => 'coffee, robusta', 'per' => 'kg', 'hs' => ['0901']],
        'kakao' => ['name' => 'Kakao', 'group' => 'landwirtschaft', 'series' => 'cocoa', 'per' => 'kg', 'hs' => ['1801']],
        'tee' => ['name' => 'Tee (Durchschnitt)', 'group' => 'landwirtschaft', 'series' => 'tea, avg 3 auctions', 'per' => 'kg', 'hs' => ['0902']],
        'orangen' => ['name' => 'Orangen', 'group' => 'landwirtschaft', 'series' => 'orange', 'per' => 'kg', 'hs' => ['0805']],
        'bananen' => ['name' => 'Bananen (Europa)', 'group' => 'landwirtschaft', 'series' => 'banana, europe', 'per' => 'kg', 'hs' => ['0803']],
        'rindfleisch' => ['name' => 'Rindfleisch', 'group' => 'landwirtschaft', 'series' => 'beef', 'per' => 'kg', 'hs' => ['0201', '0202']],
        'haehnchen' => ['name' => 'Hähnchenfleisch', 'group' => 'landwirtschaft', 'series' => 'chicken', 'per' => 'kg', 'hs' => ['0207']],
        'erdnuesse' => ['name' => 'Erdnüsse', 'group' => 'landwirtschaft', 'series' => 'groundnuts', 'per' => 't', 'hs' => ['1202']],
        // Dünger
        'harnstoff' => ['name' => 'Harnstoff', 'group' => 'duenger', 'series' => 'urea', 'per' => 't', 'hs' => ['310210']],
        'dap' => ['name' => 'DAP (Phosphatdünger)', 'group' => 'duenger', 'series' => 'dap', 'per' => 't', 'hs' => ['310530']],
        'tsp' => ['name' => 'TSP (Phosphatdünger)', 'group' => 'duenger', 'series' => 'tsp', 'per' => 't', 'hs' => ['3103']],
        'kali' => ['name' => 'Kali (Kaliumchlorid)', 'group' => 'duenger', 'series' => 'potassium chloride', 'per' => 't', 'hs' => ['3104']],
        'phosphat' => ['name' => 'Rohphosphat', 'group' => 'duenger', 'series' => 'phosphate rock', 'per' => 't', 'hs' => ['2510']],
        // Holz und Naturfasern
        'rundholz' => ['name' => 'Rundholz (Malaysia)', 'group' => 'holz', 'series' => 'logs, malaysian', 'per' => 'm3', 'hs' => ['4403']],
        'schnittholz' => ['name' => 'Schnittholz (Malaysia)', 'group' => 'holz', 'series' => 'sawnwood, malaysian', 'per' => 'm3', 'hs' => ['4407']],
        'sperrholz' => ['name' => 'Sperrholz', 'group' => 'holz', 'series' => 'plywood', 'per' => 'platte', 'hs' => ['4412']],
        'baumwolle' => ['name' => 'Baumwolle', 'group' => 'holz', 'series' => 'cotton, a index', 'per' => 'kg', 'hs' => ['5201']],
        'kautschuk' => ['name' => 'Naturkautschuk (RSS3)', 'group' => 'holz', 'series' => 'rubber, rss3', 'per' => 'kg', 'hs' => ['4001']],
    ],

    // Herkunft: Importe nach Herkunftsland (Eurostat Comext, Warencodes je Rohstoff). Österreich und Deutschland sind Meldeländer; für die Schweiz gibt es
    // eine eigene Zollstatistik, die für diese Warengruppen noch nicht angebunden ist (Datenlücke mit Grund).
    'origin' => [
        'months' => 12, 'markets' => ['AT' => 'AT', 'DE' => 'DE'],
        // EU-Mitgliedsländer: Bei Käufen von dort ist das Lieferland meist ein Handelsplatz, nicht der Ursprung (siehe Methodik).
        'eu' => ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'],
    ],

    // Anzeigeeinheit je Mengeneinheit
    'units' => [
        't' => '/t', 'kg' => '/kg', 'oz' => '/Feinunze', 'm3' => '/m³', 'dmtu' => '/dmtu', 'platte' => ' Cent/Platte',
    ],

    // Wie viele Monate Verlauf gespeichert werden und wie alt der letzte Wert höchstens sein darf (sonst Datenlücke).
    'months_kept' => 120,
    'max_age_months' => 4,
];
