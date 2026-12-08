<?php

namespace App\Support;

/**
 * Welche Datenquelle dient welchem Radar? Quelle der Wahrheit: `radars` je Quelle in config/freshradar.php (ohne Angabe: Obst & Gemüse).
 * Eine Quelle darf mehreren Radaren dienen (z. B. Seewege: Obst & Gemüse und Energie) – der Admin zeigt dann überall, wo sie genutzt wird.
 */
class Radars
{
    /** @return list<string> */
    public static function ofSource(string $key): array
    {
        $cfg = config("freshradar.sources.$key", []);

        return array_values((array) ($cfg['radars'] ?? [$cfg['radar'] ?? 'fresh']));
    }

    /** @return list<string> Quellen eines Radars */
    public static function sourcesOf(string $radar): array
    {
        return array_values(array_filter(array_keys(config('freshradar.sources')), fn ($k) => in_array($radar, self::ofSource($k), true)));
    }

    /** @return array<string,array{key:string,name:string,subtitle:string,status:string,home:?string}> Radare mit eigenem Admin-Bereich (alles außer „in Planung“) */
    public static function admin(): array
    {
        $out = [];
        foreach (config('radars') as $r) {
            if ($r['status'] !== 'planned') {
                $out[$r['key']] = ['key' => $r['key'], 'name' => $r['name'], 'subtitle' => $r['subtitle'], 'status' => $r['status'], 'home' => $r['home'] ?? null];
            }
        }

        return $out;
    }

    public static function label(string $radar): string
    {
        return collect(config('radars'))->firstWhere('key', $radar)['subtitle'] ?? $radar;
    }

    /** Admin-Gruppe (Navigation) eines Radars. */
    public static function group(string $radar): string
    {
        return self::label($radar);
    }
}
