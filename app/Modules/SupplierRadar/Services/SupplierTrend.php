<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Models\SupplierLevel;

/** Verlauf der Lage je Lieferant: ein Eintrag je Tag (der letzte Lauf des Tages gilt), 400 Tage Aufbewahrung. */
class SupplierTrend
{
    /** @return int Anzahl festgehaltener Lieferanten */
    public function snapshot(SupplierAssessment $a): int
    {
        $day = now('Europe/Vienna')->toDateString();
        $n = 0;
        foreach (Supplier::get() as $s) {
            $res = $a->engine()->assess($a->country($s->country)['input'], $s->importance, $s->replacement);
            SupplierLevel::updateOrCreate(['supplier_id' => $s->id, 'day' => $day], ['level' => $res['level'], 'urgency' => $res['urgency']]);
            $n++;
        }
        SupplierLevel::where('day', '<', now()->subDays(400)->toDateString())->delete();

        return $n;
    }

    /** Stufe je Tag als Wert (Stabil 0, Beobachten 33, Erhöht 67, Kritisch 100; Unklar = Lücke). @return array<int,list<?float>> */
    public function series(array $ids, int $days = 30): array
    {
        $from = now('Europe/Vienna')->startOfDay()->subDays($days - 1);
        $val = ['stable' => 0, 'watch' => 33, 'elevated' => 67, 'critical' => 100];
        $rows = SupplierLevel::whereIn('supplier_id', $ids)->where('day', '>=', $from->toDateString())->get();
        $out = [];
        foreach ($ids as $id) {
            $by = [];
            foreach ($rows->where('supplier_id', $id) as $r) {
                $by[substr((string) $r->day, 0, 10)] = $val[$r->level] ?? null;
            }
            $out[$id] = array_map(fn ($i) => $by[$from->copy()->addDays($i)->toDateString()] ?? null, range(0, $days - 1));
        }

        return $out;
    }
}
