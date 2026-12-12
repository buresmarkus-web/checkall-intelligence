<?php

/*
 * SupplierRadar – Stammdaten: Länder zur Auswahl (ISO2 => deutscher Name) und die Zuordnung der EU-Sanktionsprogramme zu Ländern.
 * Das sind feste Zuordnungen (Struktur), keine Messwerte. Ob ein Programm GERADE besteht, kommt aus der abgerufenen Sanktionsliste.
 */
return [
    // Nachweise (privat, vom Nutzer eingetragen): Arten zur Auswahl und Warnstufen in Tagen vor Ablauf. Änderungen im CHANGELOG festhalten.
    'documents' => [
        'types' => [
            'ifs' => 'IFS Food', 'brc' => 'BRCGS', 'fssc' => 'FSSC 22000', 'globalgap' => 'GlobalGAP', 'bio' => 'Bio-Zertifikat', 'iso9001' => 'ISO 9001',
            'iso14001' => 'ISO 14001', 'insurance' => 'Haftpflichtversicherung', 'contract' => 'Liefervertrag', 'audit' => 'Audit/Lieferantenbewertung',
            'coc' => 'Verhaltenskodex (unterzeichnet)', 'selbstauskunft' => 'Lieferanten-Selbstauskunft', 'risikoanalyse' => 'Risikoanalyse (Sorgfaltspflichten)', 'eudr' => 'EUDR-Nachweis (Entwaldungsfreiheit)',
            'other' => 'Sonstiger Nachweis',
        ],
        'warn_days' => [60, 30, 7],
        'diligence' => ['coc', 'selbstauskunft', 'risikoanalyse', 'eudr'],   // Nachweisarten der Seite „Sorgfaltspflichten“
    ],

    // Excel-/CSV-Import: Grenzen und zusätzliche Schreibweisen für Länder (normalisiert: Kleinbuchstaben, ohne Umlaute/Leerzeichen/Satzzeichen). Änderungen im CHANGELOG festhalten.
    'import' => [
        'max_kb' => 2048, 'max_rows' => 500, 'max_suppliers' => 500,
        'country_aliases' => [
            'usa' => 'US', 'vereinigtestaaten' => 'US', 'vereinigtestaatenvonamerika' => 'US', 'unitedstatesofamerica' => 'US', 'unitedstates' => 'US', 'amerika' => 'US',
            'uk' => 'GB', 'grossbritannien' => 'GB', 'greatbritain' => 'GB', 'england' => 'GB', 'vereinigteskoenigreich' => 'GB', 'britain' => 'GB',
            'tschechischerepublik' => 'CZ', 'czechrepublic' => 'CZ', 'tuerkiye' => 'TR', 'turkiye' => 'TR', 'russischefoederation' => 'RU', 'weissrussland' => 'BY',
            'vae' => 'AE', 'uae' => 'AE', 'emirate' => 'AE', 'korea' => 'KR', 'suedkorea' => 'KR', 'republikkorea' => 'KR', 'elfenbeinkueste' => 'CI', 'ivorycoast' => 'CI', 'cotedivoire' => 'CI',
            'holland' => 'NL', 'moldawien' => 'MD', 'mazedonien' => 'MK', 'bosnien' => 'BA', 'volksrepublikchina' => 'CN', 'prchina' => 'CN', 'hongkong' => 'HK', 'swiss' => 'CH', 'brasil' => 'BR',
        ],
    ],

    // Nachrichten-Hinweise je Land (GDELT): nur Ländernamen werden abgefragt, nie Lieferanten- oder Ortsnamen. Pause wegen der Abfragegrenze der Quelle.
    'news' => [
        'pause_seconds' => 10, 'max_countries' => 30, 'max_items' => 5, 'timespan' => '3d',
        'themes' => ['STRIKE', 'DISASTER_FIRE', 'MARITIME_INCIDENT', 'MANMADE_DISASTER', 'NATURAL_DISASTER_FLOOD', 'ECON_BANKRUPTCY'],
    ],

    // Zusätzliche Warengruppen zu den Materialgruppen (config/materials.php) und den Obst-/Gemüse-Gruppen (freshradar_ki.groups).
    'extra_categories' => [
        'blumen_pflanzen' => 'Blumen und Pflanzen', 'erde_substrate' => 'Erde und Substrate', 'duenger' => 'Dünger und Pflanzenschutz',
        'verpackung' => 'Verpackung', 'energie' => 'Energie und Brennstoffe', 'textil' => 'Textilien und Bekleidung', 'lebensmittel' => 'Lebensmittel (ohne Obst/Gemüse)',
        'dienstleistung' => 'Dienstleistung und Logistik', 'sonstiges' => 'Sonstiges',
    ],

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

    // Englische Ländernamen, wie sie in den Ortsangaben der Erdbebenmeldungen (USGS) vorkommen: Name => ISO2. US-Bundesstaaten zählen zu den USA.
    'quake_names' => [
        'Austria' => 'AT', 'Germany' => 'DE', 'Switzerland' => 'CH', 'Liechtenstein' => 'LI', 'Italy' => 'IT', 'France' => 'FR', 'Spain' => 'ES', 'Portugal' => 'PT',
        'Netherlands' => 'NL', 'Belgium' => 'BE', 'Luxembourg' => 'LU', 'United Kingdom' => 'GB', 'Ireland' => 'IE', 'Denmark' => 'DK', 'Sweden' => 'SE', 'Norway' => 'NO',
        'Finland' => 'FI', 'Poland' => 'PL', 'Czech Republic' => 'CZ', 'Czechia' => 'CZ', 'Slovakia' => 'SK', 'Hungary' => 'HU', 'Slovenia' => 'SI', 'Croatia' => 'HR',
        'Romania' => 'RO', 'Bulgaria' => 'BG', 'Greece' => 'GR', 'Serbia' => 'RS', 'Bosnia and Herzegovina' => 'BA', 'Albania' => 'AL', 'North Macedonia' => 'MK',
        'Estonia' => 'EE', 'Latvia' => 'LV', 'Lithuania' => 'LT', 'Ukraine' => 'UA', 'Moldova' => 'MD', 'Turkey' => 'TR', 'Russia' => 'RU', 'Belarus' => 'BY',
        'China' => 'CN', 'Hong Kong' => 'HK', 'Taiwan' => 'TW', 'Japan' => 'JP', 'South Korea' => 'KR', 'India' => 'IN', 'Pakistan' => 'PK', 'Bangladesh' => 'BD',
        'Vietnam' => 'VN', 'Thailand' => 'TH', 'Malaysia' => 'MY', 'Indonesia' => 'ID', 'Philippines' => 'PH', 'Singapore' => 'SG', 'Sri Lanka' => 'LK', 'Cambodia' => 'KH',
        'Canada' => 'CA', 'Mexico' => 'MX', 'Brazil' => 'BR', 'Argentina' => 'AR', 'Chile' => 'CL', 'Colombia' => 'CO', 'Peru' => 'PE', 'Ecuador' => 'EC',
        'Morocco' => 'MA', 'Egypt' => 'EG', 'Tunisia' => 'TN', 'South Africa' => 'ZA', 'Kenya' => 'KE', 'Ethiopia' => 'ET', 'Ghana' => 'GH', "Cote d'Ivoire" => 'CI',
        'Israel' => 'IL', 'United Arab Emirates' => 'AE', 'Saudi Arabia' => 'SA', 'Iran' => 'IR', 'Iraq' => 'IQ', 'Australia' => 'AU', 'New Zealand' => 'NZ',
        'Alabama' => 'US', 'Alaska' => 'US', 'Arizona' => 'US', 'Arkansas' => 'US', 'California' => 'US', 'Colorado' => 'US', 'Hawaii' => 'US', 'Idaho' => 'US', 'Kansas' => 'US',
        'Montana' => 'US', 'Nevada' => 'US', 'New Mexico' => 'US', 'Oklahoma' => 'US', 'Oregon' => 'US', 'Tennessee' => 'US', 'Texas' => 'US', 'Utah' => 'US', 'Washington' => 'US', 'Wyoming' => 'US',
    ],

    // EU-Sanktionsprogramm (Code in der Liste) => Land, gegen das es sich richtet. Programme ohne Länderbezug (z. B. Terrorismus, Menschenrechte, Cyber) sind absichtlich nicht aufgeführt.
    'programmes' => [
        'RUS' => 'RU', 'RUSDA' => 'RU', 'UKR' => 'RU', 'BLR' => 'BY', 'IRN' => 'IR', 'SYR' => 'SY', 'PRK' => 'KP', 'AFG' => 'AF', 'MMR' => 'MM', 'COD' => 'CD', 'IRQ' => 'IQ',
        'VEN' => 'VE', 'LBY' => 'LY', 'MDA' => 'MD', 'TUN' => 'TN', 'SOM' => 'SO', 'NIC' => 'NI', 'HTI' => 'HT', 'CAF' => 'CF', 'YEM' => 'YE', 'SDN' => 'SD', 'SDNZ' => 'SD',
        'SSD' => 'SS', 'GTM' => 'GT', 'GIN' => 'GN', 'MLI' => 'ML',
    ],
];
