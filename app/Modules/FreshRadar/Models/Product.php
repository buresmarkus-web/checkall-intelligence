<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'fresh_products';

    protected $guarded = [];

    protected $casts = ['is_group_position' => 'boolean', 'active' => 'boolean'];
}
