<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\FreshRadar\Models\Observation;

/** Vergleicht die Weltbank-Preise mit den IWF-Reihen (gleicher Monat). Reine Prüfung, kein Einfluss auf die Lage. */
class CommodityCrossCheck
{
    public const TOLERANCE_PCT = 3.0;

    /** @return list<array{key:string,name:string,period:?string,wb:?float,imf:?float,diff_pct:?float,status:string}> status: ok|abweichung|luecke */
    public function results(): array
    {
        $out = [];
        foreach (\App\Modules\CommodityRadar\Collectors\ImfCrossCheckCollector::SERIES as $key => $id) {
            $imf = Observation::where('source_key', 'imf_crosscheck')->where('subject_type', 'check')->where('subject_key', $key)->where('status', 'ok')->orderByDesc('fetched_at')->first();
            $wb = Observation::where('source_key', 'wb_pinksheet')->where('subject_type', 'commodity')->where('subject_key', $key)->where('status', 'ok')->orderByDesc('fetched_at')->first();
            $out[] = $this->compare($key, config("commodities.items.$key.name", $key), $wb?->payload['points'] ?? [], $imf?->payload['points'] ?? []);
        }

        return $out;
    }

    /** @param list<array{0:string,1:float}> $wb @param list<array{0:string,1:float}> $imf */
    public function compare(string $key, string $name, array $wb, array $imf): array
    {
        $base = ['key' => $key, 'name' => $name, 'period' => null, 'wb' => null, 'imf' => null, 'diff_pct' => null, 'status' => 'luecke'];
        $w = collect($wb)->mapWithKeys(fn ($p) => [$p[0] => (float) $p[1]]);
        // jüngster Monat, den beide Quellen haben
        foreach (collect($imf)->reverse() as [$ym, $v]) {
            if ($w->has($ym) && $w[$ym] > 0) {
                $d = round(($v - $w[$ym]) / $w[$ym] * 100, 1);

                return ['period' => $ym, 'wb' => $w[$ym], 'imf' => (float) $v, 'diff_pct' => $d, 'status' => abs($d) <= self::TOLERANCE_PCT ? 'ok' : 'abweichung'] + $base;
            }
        }

        return $base;
    }
}
