<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'fresh_products';

    protected $guarded = [];

    protected $casts = [
        'is_group_position' => 'boolean', 'active' => 'boolean', 'storable' => 'boolean',
        'season_months' => 'array', 'editorial' => 'array',
    ];

    public function regionAt()
    {
        return $this->belongsTo(Region::class, 'region_at_id');
    }

    public function regionImport()
    {
        return $this->belongsTo(Region::class, 'region_import_id');
    }

    public function latestScore()
    {
        return $this->hasOne(Score::class)->latestOfMany('calculated_at');
    }

    public function alternatives()
    {
        return $this->belongsToMany(Region::class, 'fresh_product_alternatives', 'product_id', 'region_id');
    }
}
