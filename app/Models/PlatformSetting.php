<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Einfache Betreiber-Einstellungen (Schalter), im Admin änderbar. Nie für Zugangsdaten. */
class PlatformSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public static function get(string $key): ?string
    {
        return static::find($key)?->value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Wochenbriefing freigegeben? Der Schalter im Admin gilt; ohne Eintrag gilt die Vorgabe aus der Konfiguration (Freigabe des Auftraggebers: an). */
    public static function briefingEnabled(): bool
    {
        $v = static::get('briefing_enabled');

        return $v === null ? (bool) config('freshradar.briefing.enabled') : $v === '1';
    }
}
