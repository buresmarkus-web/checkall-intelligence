<?php

namespace App\Modules\FreshRadar\Services;

/** Gleicht Produktnamen des AMA-Berichts (wechseln je Ausgabe) mit unseren Sorten ab. */
class AmaNames
{
    public static function normalize(string $name): string
    {
        $n = mb_strtolower($name, 'UTF-8');
        $n = strtr($n, ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'é' => 'e', 'è' => 'e']);
        $n = preg_replace('/[^a-z]/', '', $n);

        return preg_replace('/(en|n|e|s)$/', '', $n);
    }

    public static function matches(string $productKey, string $reportName): bool
    {
        $target = self::normalize($reportName);
        foreach (config("freshradar.sources.ama.names.$productKey", []) as $candidate) {
            if (self::normalize($candidate) === $target) {
                return true;
            }
        }

        return false;
    }
}
