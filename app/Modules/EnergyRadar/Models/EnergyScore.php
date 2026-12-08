<?php

namespace App\Modules\EnergyRadar\Models;

use App\Casts\CompressedJson;
use Illuminate\Database\Eloquent\Model;

class EnergyScore extends Model
{
    protected $guarded = [];

    protected $casts = ['calculated_at' => 'datetime', 'result' => CompressedJson::class, 'input' => CompressedJson::class];
}
