<?php

namespace App\Modules\LogisticsRadar\Models;

use App\Casts\CompressedJson;
use Illuminate\Database\Eloquent\Model;

class LogisticsScore extends Model
{
    protected $guarded = [];

    protected $casts = ['calculated_at' => 'datetime', 'result' => CompressedJson::class, 'input' => CompressedJson::class];
}
