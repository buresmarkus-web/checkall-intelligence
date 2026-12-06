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
}
