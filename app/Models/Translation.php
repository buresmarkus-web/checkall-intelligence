<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Übersetzungsspeicher Deutsch → Englisch (Texte mit Zahlen-Platzhaltern). Vom Betreiber korrigierte Einträge (manual) bleiben erhalten. */
class Translation extends Model
{
    protected $guarded = [];

    protected $casts = ['manual' => 'boolean'];
}
