<?php

namespace App\Modules\LogisticsRadar\Models;

use Illuminate\Database\Eloquent\Model;

/** „Meine Routen“: eine Strecke des Kunden mit Verkehrsträger, Knoten auf der Strecke und Wichtigkeit. */
class LogisticsRoute extends Model
{
    protected $guarded = [];

    protected $casts = ['nodes' => 'array'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
