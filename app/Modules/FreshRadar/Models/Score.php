<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    protected $table = 'fresh_scores';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['result' => 'array', 'input' => 'array', 'calculated_at' => 'datetime', 'score' => 'float', 'coverage' => 'float'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
