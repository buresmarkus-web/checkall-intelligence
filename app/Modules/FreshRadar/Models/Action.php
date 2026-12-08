<?php

namespace App\Modules\FreshRadar\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Maßnahme zu einer Sorte (SCRM): Besitzer, Frist, Status. Standardmäßig nur für den Verfasser sichtbar, mit „teilen“ für alle Angemeldeten. */
class Action extends Model
{
    protected $table = 'fresh_actions';

    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'shared' => 'boolean'];

    public const STATUS = ['open' => 'Offen', 'doing' => 'In Arbeit', 'done' => 'Erledigt'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Maßnahmen eines Radars (Standard: Obst & Gemüse). */
    public function scopeOfRadar($q, string $radar = 'fresh')
    {
        return $q->where('radar', $radar);
    }

    public function scopeVisibleTo($q, int $userId)
    {
        return $q->where(fn ($w) => $w->where('user_id', $userId)->orWhere('shared', true));
    }
}
