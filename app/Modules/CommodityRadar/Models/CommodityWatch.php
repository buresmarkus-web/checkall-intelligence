<?php

namespace App\Modules\CommodityRadar\Models;

use Illuminate\Database\Eloquent\Model;

/** „Meine Rohstoffe“: ein Rohstoff auf der Merkliste eines Benutzers, optional mit Kostenanteil in %. */
class CommodityWatch extends Model
{
    protected $table = 'commodity_watch';

    protected $guarded = [];

    protected $casts = ['cost_share' => 'float'];
}
