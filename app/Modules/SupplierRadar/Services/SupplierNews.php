<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Support\Carbon;

/** Nachrichten-Hinweise je Land aus dem letzten erfolgreichen Abruf. Kein Eintrag oder abgelaufen = Datenlücke (null), nie „keine Meldungen“. */
class SupplierNews
{
    /** @return array<string,?array{count:int,items:list<array>,asof:Carbon}> */
    public static function forCountries(array $isos): array
    {
        $max = (int) config('freshradar.sources.gdelt_news.max_age_minutes', 1440);
        $out = array_fill_keys($isos, null);
        $rows = Observation::where('source_key', 'gdelt_news')->where('metric', 'news_events')->where('subject_type', 'country')->whereIn('subject_key', $isos)
            ->where('status', 'ok')->where('fetched_at', '>=', now()->subMinutes($max))->orderBy('fetched_at')->orderBy('id')->get();
        foreach ($rows as $o) {
            $items = is_array($o->payload['items'] ?? null) ? $o->payload['items'] : [];
            $out[$o->subject_key] = ['count' => count($items), 'items' => $items, 'asof' => Carbon::parse($o->fetched_at)];
        }

        return $out;
    }
}
