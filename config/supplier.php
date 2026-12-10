<?php

/*
 * SupplierRadar – Stammdaten: Länder zur Auswahl (ISO2 => deutscher Name) und die Zuordnung der EU-Sanktionsprogramme zu Ländern.
 * Das sind feste Zuordnungen (Struktur), keine Messwerte. Ob ein Programm GERADE besteht, kommt aus der abgerufenen Sanktionsliste.
 */
return [
    'countries' => [
        'AT' => 'Österreich', 'DE' => 'Deutschland', 'CH' => 'Schweiz', 'LI' => 'Liechtenstein', 'IT' => 'Italien', 'FR' => 'Frankreich', 'ES' => 'Spanien', 'PT' => 'Portugal',
        'NL' => 'Niederlande', 'BE' => 'Belgien', 'LU' => 'Luxemburg', 'GB' => 'Vereinigtes Königreich', 'IE' => 'Irland', 'DK' => 'Dänemark', 'SE' => 'Schweden',
        'NO' => 'Norwegen', 'FI' => 'Finnland', 'PL' => 'Polen', 'CZ' => 'Tschechien', 'SK' => 'Slowakei', 'HU' => 'Ungarn', 'SI' => 'Slowenien', 'HR' => 'Kroatien',
        'RO' => 'Rumänien', 'BG' => 'Bulgarien', 'GR' => 'Griechenland', 'RS' => 'Serbien', 'BA' => 'Bosnien und Herzegowina', 'AL' => 'Albanien', 'MK' => 'Nordmazedonien',
        'EE' => 'Estland', 'LV' => 'Lettland', 'LT' => 'Litauen', 'UA' => 'Ukraine', 'MD' => 'Moldau', 'TR' => 'Türkei', 'RU' => 'Russland', 'BY' => 'Belarus',
        'CN' => 'China', 'HK' => 'Hongkong', 'TW' => 'Taiwan', 'JP' => 'Japan', 'KR' => 'Südkorea', 'IN' => 'Indien', 'PK' => 'Pakistan', 'BD' => 'Bangladesch',
        'VN' => 'Vietnam', 'TH' => 'Thailand', 'MY' => 'Malaysia', 'ID' => 'Indonesien', 'PH' => 'Philippinen', 'SG' => 'Singapur', 'LK' => 'Sri Lanka', 'KH' => 'Kambodscha',
        'US' => 'USA', 'CA' => 'Kanada', 'MX' => 'Mexiko', 'BR' => 'Brasilien', 'AR' => 'Argentinien', 'CL' => 'Chile', 'CO' => 'Kolumbien', 'PE' => 'Peru', 'EC' => 'Ecuador',
        'MA' => 'Marokko', 'EG' => 'Ägypten', 'TN' => 'Tunesien', 'ZA' => 'Südafrika', 'KE' => 'Kenia', 'ET' => 'Äthiopien', 'GH' => 'Ghana', 'CI' => 'Elfenbeinküste',
        'IL' => 'Israel', 'AE' => 'Vereinigte Arabische Emirate', 'SA' => 'Saudi-Arabien', 'IR' => 'Iran', 'IQ' => 'Irak', 'AU' => 'Australien', 'NZ' => 'Neuseeland',
    ],

    // EU-Sanktionsprogramm (Code in der Liste) => Land, gegen das es sich richtet. Programme ohne Länderbezug (z. B. Terrorismus, Menschenrechte, Cyber) sind absichtlich nicht aufgeführt.
    'programmes' => [
        'RUS' => 'RU', 'RUSDA' => 'RU', 'UKR' => 'RU', 'BLR' => 'BY', 'IRN' => 'IR', 'SYR' => 'SY', 'PRK' => 'KP', 'AFG' => 'AF', 'MMR' => 'MM', 'COD' => 'CD', 'IRQ' => 'IQ',
        'VEN' => 'VE', 'LBY' => 'LY', 'MDA' => 'MD', 'TUN' => 'TN', 'SOM' => 'SO', 'NIC' => 'NI', 'HTI' => 'HT', 'CAF' => 'CF', 'YEM' => 'YE', 'SDN' => 'SD', 'SDNZ' => 'SD',
        'SSD' => 'SS', 'GTM' => 'GT', 'GIN' => 'GN', 'MLI' => 'ML',
    ],
];
