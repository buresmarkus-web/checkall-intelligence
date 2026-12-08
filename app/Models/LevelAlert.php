<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lage-Alarm: Mail, sobald die Lage eines Eintrags die gewählte Stufe erreicht (je Benutzer, Radar und Eintrag). */
class LevelAlert extends Model
{
    protected $guarded = [];

    protected $casts = ['armed' => 'boolean', 'last_sent_at' => 'datetime'];

    public const LEVELS = ['watch' => 'Beobachten', 'elevated' => 'Erhöht', 'critical' => 'Kritisch'];

    public const RANK = ['stable' => 0, 'watch' => 1, 'elevated' => 2, 'critical' => 3];
}
