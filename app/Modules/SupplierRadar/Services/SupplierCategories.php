<?php

namespace App\Modules\SupplierRadar\Services;

use App\Support\TableReader;

/**
 * Warengruppen für Lieferanten (feste Auswahlliste, damit Auswertungen und Excel-Dropdowns stimmen): Materialgruppen des Rohstoff-Radars,
 * Obst-und-Gemüse-Gruppen und einige allgemeine Gruppen. Das freie Feld „Produkt“ ergänzt die Gruppe.
 */
class SupplierCategories
{
    /** @return array<string,string> Schlüssel => Anzeigename */
    public static function all(): array
    {
        $out = [];
        foreach (config('materials.items') as $k => $m) {
            $out[$k] = $m['name'];
        }
        foreach (config('freshradar_ki.groups') as $k => $g) {
            $out['fresh_'.$k] = 'Obst/Gemüse: '.$g['name'];
        }

        return $out + config('supplier.extra_categories');
    }

    private static function norm(string $s): string
    {
        return (new TableReader)->norm($s);
    }

    /** Schlüssel zu Anzeigename oder Schlüssel (Groß-/Kleinschreibung und Umlaute egal), sonst null. */
    public static function find(string $text): ?string
    {
        $k = self::norm($text);
        if ($k === '') {
            return null;
        }
        foreach (self::all() as $key => $label) {
            if ($k === self::norm($label) || $k === self::norm($key)) {
                return $key;
            }
        }

        return null;
    }

    /** Ähnlichste Gruppe (Tippfehler) als Anzeigename, sonst null. */
    public static function suggest(string $text): ?string
    {
        $k = self::norm($text);
        if (strlen($k) < 3) {
            return null;
        }
        $best = null;
        $dist = 99;
        foreach (self::all() as $label) {
            $l = self::norm($label);
            $d = str_contains($l, $k) ? 0 : levenshtein($k, substr($l, 0, max(strlen($k), 1) + 2));
            if ($d < $dist) {
                [$best, $dist] = [$label, $d];
            }
        }

        return $dist <= max(2, (int) floor(strlen($k) / 3)) ? $best : null;
    }

    public static function label(?string $key): ?string
    {
        return $key ? (self::all()[$key] ?? null) : null;
    }

    /** „Warengruppe · Produkt“ für die Anzeige (leere Teile entfallen). */
    public static function what(?string $category, ?string $goods): string
    {
        return implode(' · ', array_filter([self::label($category), $goods]));
    }
}
