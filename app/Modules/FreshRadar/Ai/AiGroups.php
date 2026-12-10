<?php

namespace App\Modules\FreshRadar\Ai;

/** Alle KI-Gruppen über alle Bereiche (Obst & Gemüse = „fresh“, Energie = „energy“) mit Bereich, Funktionen und Mindestabstand. */
class AiGroups
{
    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        $fresh = array_map(fn ($g) => $g + ['radar' => 'fresh'], config('freshradar_ki.groups'));

        return $fresh + (array) config('freshradar_ki.energy_groups', []) + (array) config('freshradar_ki.commodity_groups', []) + (array) config('freshradar_ki.logistics_groups', []) + (array) config('freshradar_ki.supplier_groups', []);
    }

    public static function get(string $group): ?array
    {
        return self::all()[$group] ?? null;
    }

    public static function radar(string $group): string
    {
        return self::get($group)['radar'] ?? 'fresh';
    }

    /** @return list<string> */
    public static function functions(string $group): array
    {
        return self::get($group)['functions'] ?? array_keys(config('freshradar_ki.functions'));
    }

    public static function minHours(string $group, string $function): int
    {
        return (int) (self::get($group)['min_hours'][$function] ?? config("freshradar_ki.functions.$function.min_hours"));
    }

    /** @return list<string> Gruppen eines Bereichs */
    public static function ofRadar(string $radar): array
    {
        return array_keys(array_filter(self::all(), fn ($g) => $g['radar'] === $radar));
    }

    public static function radarName(string $radar): string
    {
        return (string) config("freshradar_ki.radars.$radar.name", $radar);
    }
}
