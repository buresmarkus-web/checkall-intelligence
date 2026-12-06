<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class CollectorRun extends Model
{
    protected $table = 'fresh_collector_runs';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];
}
