<?php

namespace App\Modules\FreshRadar\Models;

use Illuminate\Database\Eloquent\Model;

class SourceStatus extends Model
{
    protected $table = 'fresh_sources';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['last_run_at' => 'datetime', 'last_ok_at' => 'datetime'];

    /** Legt für jede konfigurierte Quelle eine Statuszeile an (Anzeige im Admin). */
    public static function syncWithConfig(): void
    {
        foreach (array_keys(config('freshradar.sources')) as $key) {
            static::firstOrCreate(['key' => $key]);
        }
    }

    public static function isConnectable(string $key): bool
    {
        return ! empty(config("freshradar.sources.$key.collector"));
    }

    /** null = braucht keinen Zugang, set = hinterlegt, missing = fehlt. Der Wert selbst wird nie gelesen oder angezeigt. */
    public static function keyState(string $key): ?string
    {
        $name = config("freshradar.sources.$key.credential");
        if ($name === null) {
            return null;
        }

        if (\App\Modules\FreshRadar\Services\Credentials::has($name)) {
            return 'set';
        }

        return config("freshradar.sources.$key.credential_optional") ? 'optional' : 'missing';
    }

    /** Wie alt dürfen die Daten höchstens sein? Standard: 3 Takte; je Quelle überschreibbar (`max_age_minutes`). */
    public static function maxAgeMinutes(string $key): int
    {
        return (int) config("freshradar.sources.$key.max_age_minutes", 3 * (int) config("freshradar.sources.$key.cadence_minutes", 60));
    }

    /** true, wenn es nie Daten gab oder der letzte Erfolg älter als die zulässige Höchstdauer ist (ein einzelner Fehlversuch genügt nicht). */
    public function beyondTolerance(): bool
    {
        return $this->last_ok_at === null || $this->last_ok_at->lt(now()->subMinutes(static::maxAgeMinutes($this->key)));
    }

    /** current | stale | error | never | not_connected – „veraltet“ = letzter Erfolg älter als 3 Takte. */
    public function health(): string
    {
        if (config("freshradar.sources.{$this->key}.managed_by")) {
            return 'managed';
        }
        if (! static::isConnectable($this->key)) {
            return 'not_connected';
        }
        if ($this->status === 'error') {
            return 'error';
        }
        if ($this->last_ok_at === null) {
            return 'never';
        }
        $cadence = (int) config("freshradar.sources.{$this->key}.cadence_minutes", 60);

        return $this->last_ok_at->lt(now()->subMinutes($cadence * 3)) ? 'stale' : 'current';
    }
}
