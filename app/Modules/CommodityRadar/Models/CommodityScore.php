<?php

namespace App\Modules\CommodityRadar\Models;

use App\Casts\CompressedJson;
use Illuminate\Database\Eloquent\Model;

class CommodityScore extends Model
{
    protected $guarded = [];

    protected $casts = ['calculated_at' => 'datetime', 'result' => CompressedJson::class, 'input' => CompressedJson::class];
}
