<?php

/*
 * Wirtschaftslage (Block auf der Startseite): amtliche Monatsdaten von Eurostat für Österreich, Deutschland und die Schweiz.
 * kind: index = Messwert als Index (Veränderung in %), balance = Umfragesaldo (Veränderung in Punkten). Fehlt ein Land in der Quelle: Datenlücke.
 */
return [
    'indicators' => [
        'production' => ['name' => 'Industrieproduktion', 'kind' => 'index', 'dataset' => 'sts_inpr_m', 'filters' => ['nace_r2' => 'C', 'unit' => 'I21', 's_adj' => 'SCA', 'indic_bt' => 'PRD']],
        'retail' => ['name' => 'Einzelhandel (Umsatz, Volumen)', 'kind' => 'index', 'dataset' => 'sts_trtu_m', 'filters' => ['nace_r2' => 'G47', 'unit' => 'I21', 's_adj' => 'SCA', 'indic_bt' => 'VOL_SLS']],
        'industry_confidence' => ['name' => 'Vertrauen der Industrie', 'kind' => 'balance', 'dataset' => 'ei_bsin_m_r2', 'filters' => ['indic' => 'BS-ICI', 's_adj' => 'SA', 'unit' => 'BAL']],
        'consumer_confidence' => ['name' => 'Verbrauchervertrauen', 'kind' => 'balance', 'dataset' => 'ei_bsco_m', 'filters' => ['indic' => 'BS-CSMCI', 's_adj' => 'SA', 'unit' => 'BAL']],
    ],
];
