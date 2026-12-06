<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use Illuminate\Support\Collection;

/** Entscheidungs-Cockpit: alle Sorten nach Handlungsstufe, mit Rolle (Einkauf / Disposition / QM) aus dem Haupttreiber. */
class DecisionBoard
{
    public const ROLES = ['einkauf' => 'Einkauf', 'disposition' => 'Disposition', 'qm' => 'Qualitätsmanagement'];

    /** Reihenfolge der Handlungsstufen im Cockpit. */
    public const ORDER = ['now', 'high', 'data', 'watch', 'normal'];

    /** Haupttreiber → Rolle (Methodik: Importabhängigkeit/Preise = Einkauf; Logistik/Wetter/Ereignisse = Disposition; Qualität = QM). */
    private const ROLE_BY_DRIVER = ['import' => 'einkauf', 'prices' => 'einkauf', 'logistics' => 'disposition', 'weather' => 'disposition', 'events' => 'disposition', 'quality' => 'qm'];

    /**
     * @return Collection<int,array{product:Product,r:array,role:?string,at:mixed}>
     */
    public function rows(?string $role = null): Collection
    {
        $latest = Score::max('calculated_at');
        if ($latest === null) {
            return collect();
        }
        $scores = Score::where('calculated_at', $latest)->get()->keyBy('product_id');

        return Product::where('active', true)->get()
            ->filter(fn ($p) => $scores->has($p->id))
            ->map(function ($p) use ($scores) {
                $s = $scores[$p->id];
                $r = is_array($s->result) ? $s->result : (json_decode($s->result, true) ?: []);

                return ['product' => $p, 'r' => $r, 'role' => $this->role($r), 'at' => $s->calculated_at];
            })
            ->when($role, fn ($c) => $c->where('role', $role))
            ->sortBy([fn ($a, $b) => $this->rank($a['r']) <=> $this->rank($b['r']), fn ($a, $b) => ($b['r']['score'] ?? -1) <=> ($a['r']['score'] ?? -1), fn ($a, $b) => ($b['r']['impact']['score'] ?? 0) <=> ($a['r']['impact']['score'] ?? 0)])
            ->values();
    }

    /** @return array<string,Collection> je Handlungsstufe */
    public function grouped(?string $role = null): array
    {
        $rows = $this->rows($role);

        return collect(self::ORDER)->mapWithKeys(fn ($u) => [$u => $rows->filter(fn ($x) => ($x['r']['urgency'] ?? 'data') === $u)->values()])->all();
    }

    public function role(array $r): ?string
    {
        $top = $r['drivers'][0]['key'] ?? null;

        return $top ? (self::ROLE_BY_DRIVER[$top] ?? null) : null;
    }

    private function rank(array $r): int
    {
        $i = array_search($r['urgency'] ?? 'data', self::ORDER, true);

        return $i === false ? 99 : $i;
    }
}
