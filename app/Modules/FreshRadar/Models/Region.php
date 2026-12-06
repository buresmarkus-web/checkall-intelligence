<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $table = 'fresh_regions';

    protected $guarded = [];

    protected $casts = ['eu' => 'boolean', 'lat' => 'float', 'lon' => 'float'];
}
