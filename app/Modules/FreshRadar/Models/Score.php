<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    protected $table = 'fresh_scores';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['result' => \App\Casts\CompressedJson::class, 'input' => \App\Casts\CompressedJson::class, 'calculated_at' => 'datetime', 'score' => 'float', 'coverage' => 'float'];

    /** Alle Abfragen gelten für den aktuellen Markt (AT, DE, CH); neue Zeilen tragen ihn automatisch. */
    protected static function booted(): void
    {
        static::addGlobalScope('market', fn ($q) => $q->where('fresh_scores.market', \App\Support\Market::current()));
        static::creating(function (self $s) {
            $s->market ??= \App\Support\Market::current();
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
