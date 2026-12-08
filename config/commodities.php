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
        'kupfer' => ['name' => 'Kupfer', 'group' => 'metalle', 'series' => 'copper', 'per' => 't'],
        'aluminium' => ['name' => 'Aluminium', 'group' => 'metalle', 'series' => 'aluminum', 'per' => 't'],
        'nickel' => ['name' => 'Nickel', 'group' => 'metalle', 'series' => 'nickel', 'per' => 't'],
        'zink' => ['name' => 'Zink', 'group' => 'metalle', 'series' => 'zinc', 'per' => 't'],
        'zinn' => ['name' => 'Zinn', 'group' => 'metalle', 'series' => 'tin', 'per' => 't'],
        'blei' => ['name' => 'Blei', 'group' => 'metalle', 'series' => 'lead', 'per' => 't'],
        'eisenerz' => ['name' => 'Eisenerz', 'group' => 'metalle', 'series' => 'iron ore, cfr spot', 'per' => 'dmtu'],
        // Edelmetalle
        'gold' => ['name' => 'Gold', 'group' => 'edelmetalle', 'series' => 'gold', 'per' => 'oz'],
        'silber' => ['name' => 'Silber', 'group' => 'edelmetalle', 'series' => 'silver', 'per' => 'oz'],
        'platin' => ['name' => 'Platin', 'group' => 'edelmetalle', 'series' => 'platinum', 'per' => 'oz'],
        // Landwirtschaft und Lebensmittelrohstoffe
        'weizen' => ['name' => 'Weizen (USA, weich)', 'group' => 'landwirtschaft', 'series' => 'wheat, us srw', 'per' => 't'],
        'weizen_hart' => ['name' => 'Weizen (USA, hart)', 'group' => 'landwirtschaft', 'series' => 'wheat, us hrw', 'per' => 't'],
        'mais' => ['name' => 'Mais', 'group' => 'landwirtschaft', 'series' => 'maize', 'per' => 't'],
        'gerste' => ['name' => 'Gerste', 'group' => 'landwirtschaft', 'series' => 'barley', 'per' => 't'],
        'reis' => ['name' => 'Reis (Thailand, 5 %)', 'group' => 'landwirtschaft', 'series' => 'rice, thai 5%', 'per' => 't'],
        'sojabohnen' => ['name' => 'Sojabohnen', 'group' => 'landwirtschaft', 'series' => 'soybeans', 'per' => 't'],
        'sojaoel' => ['name' => 'Sojaöl', 'group' => 'landwirtschaft', 'series' => 'soybean oil', 'per' => 't'],
        'sojaschrot' => ['name' => 'Sojaschrot', 'group' => 'landwirtschaft', 'series' => 'soybean meal', 'per' => 't'],
        'palmoel' => ['name' => 'Palmöl', 'group' => 'landwirtschaft', 'series' => 'palm oil', 'per' => 't'],
        'rapsoel' => ['name' => 'Rapsöl', 'group' => 'landwirtschaft', 'series' => 'rapeseed oil', 'per' => 't'],
        'sonnenblumenoel' => ['name' => 'Sonnenblumenöl', 'group' => 'landwirtschaft', 'series' => 'sunflower oil', 'per' => 't'],
        'kokosoel' => ['name' => 'Kokosöl', 'group' => 'landwirtschaft', 'series' => 'coconut oil', 'per' => 't'],
        'zucker' => ['name' => 'Zucker (Welt)', 'group' => 'landwirtschaft', 'series' => 'sugar, world', 'per' => 'kg'],
        'kaffee' => ['name' => 'Kaffee (Arabica)', 'group' => 'landwirtschaft', 'series' => 'coffee, arabica', 'per' => 'kg'],
        'kaffee_robusta' => ['name' => 'Kaffee (Robusta)', 'group' => 'landwirtschaft', 'series' => 'coffee, robusta', 'per' => 'kg'],
        'kakao' => ['name' => 'Kakao', 'group' => 'landwirtschaft', 'series' => 'cocoa', 'per' => 'kg'],
        'tee' => ['name' => 'Tee (Durchschnitt)', 'group' => 'landwirtschaft', 'series' => 'tea, avg 3 auctions', 'per' => 'kg'],
        'orangen' => ['name' => 'Orangen', 'group' => 'landwirtschaft', 'series' => 'orange', 'per' => 'kg'],
        'bananen' => ['name' => 'Bananen (Europa)', 'group' => 'landwirtschaft', 'series' => 'banana, europe', 'per' => 'kg'],
        'rindfleisch' => ['name' => 'Rindfleisch', 'group' => 'landwirtschaft', 'series' => 'beef', 'per' => 'kg'],
        'haehnchen' => ['name' => 'Hähnchenfleisch', 'group' => 'landwirtschaft', 'series' => 'chicken', 'per' => 'kg'],
        'erdnuesse' => ['name' => 'Erdnüsse', 'group' => 'landwirtschaft', 'series' => 'groundnuts', 'per' => 't'],
        // Dünger
        'harnstoff' => ['name' => 'Harnstoff', 'group' => 'duenger', 'series' => 'urea', 'per' => 't'],
        'dap' => ['name' => 'DAP (Phosphatdünger)', 'group' => 'duenger', 'series' => 'dap', 'per' => 't'],
        'tsp' => ['name' => 'TSP (Phosphatdünger)', 'group' => 'duenger', 'series' => 'tsp', 'per' => 't'],
        'kali' => ['name' => 'Kali (Kaliumchlorid)', 'group' => 'duenger', 'series' => 'potassium chloride', 'per' => 't'],
        'phosphat' => ['name' => 'Rohphosphat', 'group' => 'duenger', 'series' => 'phosphate rock', 'per' => 't'],
        // Holz und Naturfasern
        'rundholz' => ['name' => 'Rundholz (Malaysia)', 'group' => 'holz', 'series' => 'logs, malaysian', 'per' => 'm3'],
        'schnittholz' => ['name' => 'Schnittholz (Malaysia)', 'group' => 'holz', 'series' => 'sawnwood, malaysian', 'per' => 'm3'],
        'sperrholz' => ['name' => 'Sperrholz', 'group' => 'holz', 'series' => 'plywood', 'per' => 'platte'],
        'baumwolle' => ['name' => 'Baumwolle', 'group' => 'holz', 'series' => 'cotton, a index', 'per' => 'kg'],
        'kautschuk' => ['name' => 'Naturkautschuk (RSS3)', 'group' => 'holz', 'series' => 'rubber, rss3', 'per' => 'kg'],
    ],

    // Anzeigeeinheit je Mengeneinheit
    'units' => [
        't' => '/t', 'kg' => '/kg', 'oz' => '/Feinunze', 'm3' => '/m³', 'dmtu' => '/dmtu', 'platte' => ' Cent/Platte',
    ],

    // Wie viele Monate Verlauf gespeichert werden und wie alt der letzte Wert höchstens sein darf (sonst Datenlücke).
    'months_kept' => 120,
    'max_age_months' => 4,
];
