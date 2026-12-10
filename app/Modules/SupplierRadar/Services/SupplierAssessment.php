<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Risk\SupplierEngine;

/** Bewertet Länder und die Lieferanten eines Kontos. */
class SupplierAssessment
{
    private array $cache = [];

    public function __construct(private SupplierBoard $board) {}

    public function engine(): SupplierEngine
    {
        return new SupplierEngine(config('supplierradar_methodik'));
    }

    /** Eingabe der Engine für ein Land. */
    public function input(string $iso): array
    {
        $p = $this->board->stability($iso);
        $t = $this->board->travel($iso);

        return ['gdacs' => $this->board->gdacs($iso), 'meteoalarm' => $this->board->meteoalarm($iso), 'travel' => $t['value'] ?? null, 'pv' => $p ? ['value' => $p['value'], 'year' => $p['year']] : null, 'sanctions' => $this->board->sanctions($iso)];
    }

    /** @return array<string,mixed> Lage des Landes (mit mittlerer Wichtigkeit, ohne Ersatz) */
    public function country(string $iso): array
    {
        if (! isset($this->cache[$iso])) {
            $in = $this->input($iso);   // einmal je Land lesen (nicht doppelt)
            $this->cache[$iso] = $this->engine()->assess($in) + ['iso' => $iso, 'name' => config("supplier.countries.$iso", $iso), 'input' => $in];
        }

        return $this->cache[$iso];
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId): array
    {
        $out = [];
        foreach (Supplier::where('user_id', $userId)->orderBy('name')->get() as $s) {
            $res = $this->engine()->assess($this->country($s->country)['input'], $s->importance, $s->replacement);
            $out[] = $res + ['id' => $s->id, 'name' => $s->name, 'country' => $s->country, 'country_name' => config("supplier.countries.{$s->country}", $s->country), 'place' => $s->place, 'goods' => $s->goods, 'importance_key' => $s->importance, 'replacement' => $s->replacement];
        }

        return $out;
    }
}
