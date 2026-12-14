<?php

namespace App\Modules\SupplierRadar\Models;

use Illuminate\Database\Eloquent\Model;

/** „Meine Lieferanten“: ein Lieferant des Kunden (Name, Land, Ort, Ware, Wichtigkeit, Ersatz vorhanden). */
class Supplier extends Model
{
    protected $guarded = [];

    protected $casts = ['replacement' => 'boolean', 'share_pct' => 'integer', 'stock_days' => 'integer', 'annual_spend' => 'integer'];
}
