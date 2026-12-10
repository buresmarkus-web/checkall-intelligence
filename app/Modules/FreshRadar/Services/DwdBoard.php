<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Observation;

/** Liest die amtlichen DWD-Wetterwarnungen je Bundesland (jüngster Abruf, nicht älter als erlaubt). Ohne frischen Abruf: null (Datenlücke) – nie „keine Warnung“. */
class DwdBoard
{
    public const LEVEL = [0 => 'keine Warnung', 1 => 'Wetterwarnung', 2 => 'markante Wetterwarnung', 3 => 'Unwetterwarnung', 4 => 'extreme Unwetterwarnung'];

    /** @return array{states:list<array{code:string,state:string,level:int,events:list<string>,count:int}>,fetched:\Illuminate\Support\Carbon}|null */
    public function states(): ?array
    {
        $max = (int) config('freshradar.sources.dwd_warnings.max_age_minutes', 180);
        $rows = Observation::where('source_key', 'dwd_warnings')->where('subject_type', 'state')->where('metric', 'warning_level')->where('status', 'ok')
            ->orderByDesc('fetched_at')->orderByDesc('id')->get()->unique('subject_key')->filter(fn ($o) => $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)) && ($o->valid_until === null || $o->valid_until->gte(now())));
        if ($rows->count() < 16) {
            return null;   // unvollständig = keine belastbare Aussage
        }
        $list = $rows->map(fn ($o) => ['code' => $o->subject_key, 'state' => (string) ($o->payload['state'] ?? $o->subject_key), 'level' => (int) $o->value, 'events' => (array) ($o->payload['events'] ?? []), 'count' => (int) ($o->payload['count'] ?? 0)])
            ->sortBy([['level', 'desc'], ['state', 'asc']])->values()->all();

        return ['states' => $list, 'fetched' => $rows->max('fetched_at')];
    }

    /** Zusammenfassung für die Lage: Bundesländer mit Unwetterwarnung (Stufe 3+) und extreme Warnungen (Stufe 4); null = Datenlücke. */
    public function summary(): ?array
    {
        $s = $this->states();
        if ($s === null) {
            return null;
        }
        $un = array_values(array_filter($s['states'], fn ($x) => $x['level'] >= 3));

        return ['unwetter' => count($un), 'extreme' => count(array_filter($un, fn ($x) => $x['level'] >= 4)), 'names' => array_column($un, 'state'), 'fetched' => $s['fetched']];
    }
}
