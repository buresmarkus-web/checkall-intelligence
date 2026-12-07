<?php

namespace App\Modules\FreshRadar\Risk;

/** Texte und Farben für die Darstellung – an einer Stelle, damit Ampel und Worte überall gleich sind. */
class Labels
{
    public const LEVEL = ['stable' => 'Stabil', 'watch' => 'Beobachten', 'elevated' => 'Erhöht', 'critical' => 'Kritisch', 'unclear' => 'Unklar'];

    public const LEVEL_COLOR = ['stable' => '#248A3D', 'watch' => '#B38600', 'elevated' => '#C93400', 'critical' => '#C0261E', 'unclear' => '#6E6E73'];

    public const URGENCY = ['now' => 'Sofort prüfen', 'high' => 'Hohe Aufmerksamkeit', 'watch' => 'Beobachten', 'normal' => 'Normal', 'data' => 'Datenlage prüfen'];

    public const IMPACT = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];

    public static function flag(?string $iso2): string
    {
        if ($iso2 === null || strlen($iso2) !== 2) {
            return '';
        }
        $iso2 = strtoupper($iso2);

        return mb_chr(0x1F1E6 + ord($iso2[0]) - 65).mb_chr(0x1F1E6 + ord($iso2[1]) - 65);
    }

    /**
     * Texte für Kunden ohne Quellennamen: Datenlücken und Hinweise nennen, WAS fehlt, nicht WER es liefert.
     * Die Namen der Quellen sehen nur Administratoren (Admin → Datenquellen und Detailansicht).
     */
    public static function neutral(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }
        $text = preg_replace('/\s*\((?:EPPO|RASFF|GDACS|MeteoAlarm|IMF|BLE|AMA|FRED|EZB|ECB|PortWatch|Eurostat[^)]*)\)/u', '', $text);
        $map = [
            '/EPPO-Leitpflanzenliste/u' => 'Pflanzenschutz-Liste', '/EPPO(?: Global Database)?-?Daten/u' => 'Pflanzenschutzdaten', '/EPPO(?: Global Database)?/u' => 'Pflanzenschutz',
            '/RASFF-Daten/u' => 'Lebensmittelwarndaten', '/RASFF/u' => 'Lebensmittelwarnungen',
            '/GDACS/u' => 'Ereignisdaten',
            '/MeteoAlarm|GeoSphere(?: Austria)?/u' => 'Wetterwarnungen', '/MET Norway|Open-Meteo(?:\.com)?/u' => 'Wettervorhersage',
            '/EZB-Kurse/u' => 'Wechselkurse', '/\bEZB\b/u' => 'Wechselkurs', '/aWATTar/u' => 'Strompreis',
            '/Eurostat Comext|Comext/u' => 'Importstatistik', '/Eurostat HICP|HICP/u' => 'Preisindex', '/Eurostat/u' => 'amtliche Statistik',
            '/IMF PortWatch|PortWatch/u' => 'Seewege-Daten', '/\b(?:IMF|FRED)\b/u' => 'Marktdaten',
            '/DG AGRI|Statistik Austria|JRC MARS|\bAMA\b|\bBLE\b|NOAA/u' => 'Marktdaten',
        ];

        return preg_replace(array_keys($map), array_values($map), $text);
    }
}
