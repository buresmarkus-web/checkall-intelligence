<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\SupplierRadar\Models\SupplierDocument;
use Carbon\CarbonInterface;

/** Status der Nachweise aus Datum und Warnstufen (reine Funktion). Nur Eingaben des Nutzers – nie geprüft, nie Teil der Risikostufe. */
class SupplierDocs
{
    public const LABEL = ['valid' => 'gültig', 'soon' => 'läuft bald ab', 'expired' => 'abgelaufen', 'none' => 'noch nicht erfasst'];

    public const COLOR = ['valid' => '#1C6B30', 'soon' => '#B25E00', 'expired' => '#C0261E', 'none' => '#6E6E73'];

    /** @return array{key:string,days:int} */
    public static function status(CarbonInterface $validUntil, CarbonInterface $today): array
    {
        $days = (int) $today->copy()->startOfDay()->diffInDays($validUntil->copy()->startOfDay(), false);
        $warn = max(config('supplier.documents.warn_days'));

        return ['key' => $days < 0 ? 'expired' : ($days <= $warn ? 'soon' : 'valid'), 'days' => $days];
    }

    /** @param list<array{key:string,days:int}> $statuses @return array{key:string,valid:int,soon:int,expired:int,total:int} schlechtester Status zählt; ohne Einträge „none“ (keine Entwarnung) */
    public static function summary(array $statuses): array
    {
        $c = ['valid' => 0, 'soon' => 0, 'expired' => 0];
        foreach ($statuses as $s) {
            $c[$s['key']]++;
        }
        $key = $statuses === [] ? 'none' : ($c['expired'] > 0 ? 'expired' : ($c['soon'] > 0 ? 'soon' : 'valid'));

        return $c + ['key' => $key, 'total' => count($statuses)];
    }

    /** @return array<int,array> supplier_id => Zusammenfassung (nur eigene Nachweise des Nutzers) */
    public function summaries(int $userId, array $supplierIds): array
    {
        $today = now('Europe/Vienna')->startOfDay();
        $by = SupplierDocument::where('user_id', $userId)->whereIn('supplier_id', $supplierIds)->get()->groupBy('supplier_id');
        $out = [];
        foreach ($supplierIds as $id) {
            $out[$id] = self::summary(($by[$id] ?? collect())->map(fn ($d) => self::status($d->valid_until, $today))->all());
        }

        return $out;
    }

    /** Nachweise des Nutzers, die bald ablaufen oder abgelaufen sind – für Briefing und Erinnerung. @return list<array{supplier:string,type:string,until:string,key:string,days:int}> */
    public static function expiringFor(int $userId): array
    {
        $today = now('Europe/Vienna')->startOfDay();
        $names = \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $userId)->pluck('name', 'id');
        $out = [];
        foreach (SupplierDocument::where('user_id', $userId)->orderBy('valid_until')->get() as $d) {
            $s = self::status($d->valid_until, $today);
            if ($s['key'] !== 'valid' && isset($names[$d->supplier_id])) {
                $out[] = ['supplier' => $names[$d->supplier_id], 'type' => config("supplier.documents.types.{$d->type}", $d->type), 'until' => $d->valid_until->format('d.m.Y')] + $s;
            }
        }

        return $out;
    }

    /** Satz für Mail/Briefing, z. B. „IFS Food bei Metall GmbH läuft in 20 Tagen ab (14.01.2027)“. */
    public static function sentence(array $e): string
    {
        return $e['type'].' bei '.$e['supplier'].($e['key'] === 'expired' ? ' ist seit '.abs($e['days']).' Tag(en) abgelaufen' : ($e['days'] === 0 ? ' läuft heute ab' : ' läuft in '.$e['days'].' Tag(en) ab')).' ('.$e['until'].')';
    }
}
