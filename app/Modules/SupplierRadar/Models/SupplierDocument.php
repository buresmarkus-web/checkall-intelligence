<?php

namespace App\Modules\SupplierRadar\Models;

use Illuminate\Database\Eloquent\Model;

/** Nachweis eines Lieferanten (z. B. IFS, Bio). Privat: nur der Besitzer (user_id) sieht und ändert ihn. */
class SupplierDocument extends Model
{
    protected $guarded = [];

    protected $casts = ['valid_until' => 'date'];
}
