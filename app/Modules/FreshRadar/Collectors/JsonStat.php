<?php

namespace App\Modules\FreshRadar\Collectors;

use RuntimeException;

/**
 * Liest das JSON-stat-Format von Eurostat (flacher Index über mehrere Dimensionen).
 * Fehlende Werte (nicht gemeldet) werden NICHT geliefert – nie als 0 ergänzt.
 */
class JsonStat
{
    /** @return list<array{dims:array<string,string>,value:float}> */
    public static function rows(array $d): array
    {
        $ids = $d['id'] ?? null;
        $sizes = $d['size'] ?? null;
        if (! is_array($ids) || ! is_array($sizes) || count($ids) !== count($sizes) || ! isset($d['dimension'])) {
            throw new RuntimeException('Eurostat: unerwartetes Format (JSON-stat ohne id/size/dimension)');
        }

        $labels = [];
        foreach ($ids as $i => $dim) {
            $index = $d['dimension'][$dim]['category']['index'] ?? null;
            if (! is_array($index)) {
                throw new RuntimeException("Eurostat: Dimension $dim ohne Index");
            }
            // index ist entweder {schlüssel: position} oder eine Liste [schlüssel,...]
            $labels[$i] = array_is_list($index) ? $index : array_flip($index);
        }

        $out = [];
        foreach (($d['value'] ?? []) as $flat => $value) {
            if ($value === null || ! is_numeric($value)) {
                continue;
            }
            $f = (int) $flat;
            $dims = [];
            for ($i = count($ids) - 1; $i >= 0; $i--) {
                $pos = $f % $sizes[$i];
                $f = intdiv($f, $sizes[$i]);
                $dims[$ids[$i]] = (string) ($labels[$i][$pos] ?? '');
            }
            $out[] = ['dims' => $dims, 'value' => (float) $value];
        }

        return $out;
    }

    /** Alle Perioden der Antwort, auch ohne Wert (um „noch nicht gemeldet“ erkennen zu können). */
    public static function periods(array $d, string $dim = 'time'): array
    {
        $index = $d['dimension'][$dim]['category']['index'] ?? [];

        return array_is_list($index) ? $index : array_keys($index);
    }
}
