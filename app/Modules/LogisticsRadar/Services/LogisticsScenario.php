<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\LogisticsRadar\Models\LogisticsRoute;

/**
 * Ausfall-Szenario: „Was, wenn dieser Knoten ausfällt?“ Zeigt die eigenen Strecken, die darüber laufen, und gleichartige Knoten mit ihrem aktuellen Status.
 * Reine Wenn-dann-Betrachtung aus den Daten der Plattform – keine Prognose; ob ein Ausweichknoten Menge und Entfernung schafft, wird NICHT bewertet.
 */
class LogisticsScenario
{
    /** @return array{node:array<string,mixed>,affected:list<array<string,mixed>>,alternatives:list<array<string,mixed>>,statusNote:string}|null */
    public function run(int $userId, string $nodeKey, array $nodes): ?array
    {
        $node = $nodes[$nodeKey] ?? null;
        if (! $node) {
            return null;
        }
        $affected = [];
        foreach (LogisticsRoute::where('user_id', $userId)->orderBy('id')->get() as $r) {
            if (! in_array($nodeKey, (array) $r->nodes, true)) {
                continue;
            }
            $others = array_values(array_filter((array) $r->nodes, fn ($k) => $k !== $nodeKey));
            $affected[] = [
                'id' => $r->id, 'name' => $r->name, 'mode' => $r->mode, 'importance' => $r->importance,
                'others' => array_map(fn ($k) => ['name' => $nodes[$k]['name'] ?? $k, 'status' => $nodes[$k]['status'] ?? 'gap'], $others),
            ];
        }
        $rank = ['ok' => 0, 'watch' => 1, 'high' => 2, 'crit' => 3, 'gap' => 4];
        $alt = array_values(array_filter($nodes, fn ($n) => $n['type'] === $node['type'] && $n['key'] !== $nodeKey));
        usort($alt, fn ($a, $b) => [$rank[$a['status']] ?? 9, $a['name']] <=> [$rank[$b['status']] ?? 9, $b['name']]);

        return ['node' => $node, 'affected' => $affected, 'alternatives' => array_slice($alt, 0, 6), 'mode' => LogisticsNodes::MODE_OF[$node['type']]];
    }
}
