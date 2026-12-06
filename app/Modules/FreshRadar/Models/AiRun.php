<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class AiRun extends Model
{
    protected $table = 'fresh_ai_runs';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['items' => 'array', 'dropped' => 'array', 'meta' => 'array', 'started_at' => 'datetime', 'cost_eur' => 'float'];
}
