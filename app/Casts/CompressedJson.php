<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * JSON, komprimiert gespeichert (gzip, base64, als gültiger JSON-String – die Spalte bleibt vom Typ JSON).
 * Liest auch ältere, unkomprimierte Zeilen. So bleiben alle Berechnungen vollständig nachvollziehbar, brauchen aber weniger Platz.
 */
class CompressedJson implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }
        $decoded = json_decode((string) $value, true);
        if (is_string($decoded)) {
            $raw = base64_decode($decoded, true);
            $json = $raw === false ? false : @gzuncompress($raw);

            return $json === false ? null : json_decode($json, true);
        }

        return $decoded;
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }

        return json_encode(base64_encode(gzcompress((string) json_encode($value, JSON_UNESCAPED_UNICODE), 6)));
    }
}
