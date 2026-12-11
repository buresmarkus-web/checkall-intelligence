<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\LogisticsRadar\Models\LogisticsRoute;

/** Bewertet die Strecken eines Kunden („Meine Routen“) mit der aktuellen Lage der Verkehrsträger und dem Status der Knoten. */
class LogisticsRouteAssessor
{
    public function __construct(private LogisticsAssessment $assessment, private LogisticsNodes $nodes, private \App\Modules\SupplierRadar\Services\SupplierAssessment $countries) {}

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId, string $market, ?array $lage = null, ?array $nodes = null): array
    {
        $lage ??= $this->assessment->forMarket($market);
        $nodes ??= $this->nodes->all();
        $out = [];
        foreach (LogisticsRoute::where('user_id', $userId)->orderBy('id')->get() as $r) {
            $out[] = $this->one($r, $lage, $nodes);
        }

        return $out;
    }

    /** @return array<string,mixed> */
    public function one(LogisticsRoute $r, array $lage, array $nodes): array
    {
        $mode = $lage['modes'][$r->mode] ?? null;
        $picked = [];
        foreach ((array) $r->nodes as $k) {
            $n = $nodes[$k] ?? null;
            $picked[] = $n ? ['name' => $n['name'], 'status' => $n['status'], 'text' => $n['text'], 'key' => $k] : ['name' => $k, 'status' => 'gap', 'text' => 'Knoten nicht mehr vorhanden', 'key' => $k];
        }
        // Länder von Start und Ziel als weitere „Knoten“ (gleiches Land: einmal).
        $ends = array_filter(['from' => $r->from_country, 'to' => $r->to_country]);
        $groups = [];
        foreach ($ends as $role => $iso) {
            $groups[$iso][] = $role;
        }
        foreach ($groups as $iso => $roles) {
            $c = $this->countries->country($iso);
            $tag = count($roles) === 2 ? 'Start und Ziel' : ($roles[0] === 'from' ? 'Start' : 'Ziel');
            $picked[] = ['name' => $c['name'].' ('.$tag.')', 'status' => config('logisticsradar_methodik.country_nodes')[$c['level']] ?? 'gap',
                'text' => $c['level'] === 'unclear' ? 'Datenlücke – zu wenig Länderdaten' : (implode(' · ', array_slice($c['reasons'], 0, 3)) ?: 'Keine Auffälligkeit'), 'key' => 'country:'.$iso, 'country' => true];
        }
        $res = $mode ? $this->assessment->engine()->route($mode, $picked, $r->importance) : ['level' => 'unclear', 'urgency' => 'data', 'reasons' => [], 'gaps' => [], 'impact' => $r->importance];

        return $res + ['id' => $r->id, 'name' => $r->name, 'mode' => $r->mode, 'mode_name' => $mode['name'] ?? $r->mode, 'importance' => $r->importance, 'nodes' => $picked, 'ends' => $r->from_country && $r->to_country ? LogisticsRouteImport::compose(['from' => [$r->from_country, $r->from_place], 'to' => [$r->to_country, $r->to_place]]) : null];
    }
}
