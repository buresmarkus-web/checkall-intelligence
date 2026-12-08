<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

/** Schalter „KI an/aus“ je Bereich (Radar). Ohne Eintrag ist die KI an. Ausgeschaltet entstehen keine KI-Kosten. */
class AiSwitch extends Model
{
    protected $primaryKey = 'radar';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['enabled' => 'boolean'];

    public static function enabled(string $radar): bool
    {
        return (bool) (static::find($radar)?->enabled ?? true);
    }

    public static function set(string $radar, bool $on): void
    {
        static::updateOrCreate(['radar' => $radar], ['enabled' => $on]);
    }
}
