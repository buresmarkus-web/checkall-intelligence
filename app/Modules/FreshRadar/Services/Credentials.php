<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Credential;
use Illuminate\Support\Facades\Schema;

/**
 * API-Zugänge: im Admin eingetragen (verschlüsselt in der Datenbank) oder als Rückfall in der .env.
 * Collector holen den Wert nur hier ab. Angezeigt wird er nirgends, in Fehlermeldungen wird er entfernt.
 */
class Credentials
{
    public static function get(string $name): ?string
    {
        $row = static::row($name);
        if ($row !== null && filled($row->value)) {
            return $row->value;
        }
        $env = config(config("freshradar.credentials.$name.config", ''));

        return filled($env) ? (string) $env : null;
    }

    public static function has(string $name): bool
    {
        return static::get($name) !== null;
    }

    /** 'admin' | 'env' | null – woher der Zugang kommt, nie der Wert. */
    public static function origin(string $name): ?string
    {
        $row = static::row($name);
        if ($row !== null && filled($row->value)) {
            return 'admin';
        }

        return filled(config(config("freshradar.credentials.$name.config", ''))) ? 'env' : null;
    }

    public static function meta(string $name): ?Credential
    {
        return static::row($name);
    }

    public static function set(string $name, string $value, ?int $userId = null): void
    {
        Credential::updateOrCreate(['key' => $name], ['value' => trim($value), 'updated_by' => $userId]);
    }

    public static function forget(string $name): void
    {
        Credential::where('key', $name)->delete();
    }

    /** Entfernt hinterlegte Zugangswerte aus einem Text (z. B. Fehlermeldungen mit Adresse samt Key). */
    public static function redact(string $text): string
    {
        foreach (array_keys((array) config('freshradar.credentials')) as $name) {
            $v = static::get($name);
            if ($v !== null && strlen($v) >= 4) {
                $text = str_replace([$v, rawurlencode($v), urlencode($v)], '***', $text);
            }
        }

        return $text;
    }

    private static function row(string $name): ?Credential
    {
        if (! Schema::hasTable('fresh_credentials')) {
            return null;
        }

        return Credential::find($name);
    }
}
