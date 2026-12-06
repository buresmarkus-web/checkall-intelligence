<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Observation extends Model
{
    protected $table = 'fresh_observations';

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'fetched_at' => 'datetime', 'valid_until' => 'datetime', 'value' => 'float'];
}
