<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $table = 'fresh_countries';

    protected $primaryKey = 'iso2';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
