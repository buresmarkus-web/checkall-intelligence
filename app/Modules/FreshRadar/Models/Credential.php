<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class Credential extends Model
{
    protected $table = 'fresh_credentials';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Verschlüsselt mit APP_KEY. Der Wert wird nie angezeigt oder protokolliert. */
    protected $casts = ['value' => 'encrypted'];

    protected $hidden = ['value'];
}
