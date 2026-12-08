<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'fresh_products';

    protected $guarded = [];

    protected $casts = [
        'is_group_position' => 'boolean', 'active' => 'boolean', 'storable' => 'boolean',
        'season_months' => 'array', 'editorial' => 'array', 'names' => 'array', 'domestic' => 'array',
    ];

    /** Anzeigename im aktuellen Markt (z. B. „Tomate (Paradeiser)“ in Deutschland); ohne eigenen Namen gilt der österreichische. */
    public function getNameDeAttribute($value): ?string
    {
        $names = $this->attributes['names'] ?? null;
        $names = is_string($names) ? (json_decode($names, true) ?: []) : (array) $names;

        return $names[\App\Support\Market::current()] ?? $value;
    }

    /** Alle bekannten Namen der Sorte (für die Suche: „Tomate“ findet auch „Paradeiser“). */
    public function allNames(): array
    {
        $names = $this->attributes['names'] ?? null;
        $names = is_string($names) ? (json_decode($names, true) ?: []) : (array) $names;

        return array_values(array_unique(array_merge([$this->attributes['name_de'] ?? ''], array_values($names))));
    }

    /** Sortenwert 1–5 vom Administrator; leer = automatisch. Alles außerhalb 1–5 wird verworfen. */
    public function setWeightOverrideAttribute($v): void
    {
        $v = ($v === '' || $v === null) ? null : (int) $v;
        $this->attributes['weight_override'] = ($v !== null && $v >= 1 && $v <= 5) ? $v : null;
    }

    public function regionAt()
    {
        return $this->belongsTo(Region::class, 'region_at_id');
    }

    public function regionImport()
    {
        return $this->belongsTo(Region::class, 'region_import_id');
    }

    public function latestScore()
    {
        return $this->hasOne(Score::class)->latestOfMany('calculated_at');
    }

    public function alternatives()
    {
        return $this->belongsToMany(Region::class, 'fresh_product_alternatives', 'product_id', 'region_id');
    }
}
