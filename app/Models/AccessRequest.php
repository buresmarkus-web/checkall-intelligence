<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Zugangsanfrage von der Startseite. Konten entstehen erst durch Freischaltung des Administrators (keine Selbstregistrierung). */
class AccessRequest extends Model
{
    protected $guarded = [];

    protected $casts = ['consent_at' => 'datetime', 'handled_at' => 'datetime'];

    public const STATUS = ['new' => 'Neu', 'approved' => 'Freigeschaltet', 'rejected' => 'Abgelehnt'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
