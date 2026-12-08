<?php

namespace App\Modules\FreshRadar\Services;

/** Setzt ausschließlich erlaubte Mail-Einstellungen in einer .env-Datei (vorhandene Zeile ersetzen, sonst anhängen). Gibt nie Werte aus. */
class EnvWriter
{
    public const ALLOWED = ['MAIL_MAILER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_SCHEME', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME', 'FRESHRADAR_REQUEST_MAIL', 'FRESHRADAR_CONTACT_MAIL'];

    /**
     * @param  array<string,mixed>  $input
     * @return array{set:list<string>,ignored:list<string>}
     */
    public function apply(array $input, string $path): array
    {
        $values = [];
        $ignored = [];
        foreach ($input as $key => $value) {
            if (! in_array($key, self::ALLOWED, true)) {
                $ignored[] = (string) $key;

                continue;
            }
            if (! is_string($value) || trim($value) === '' || preg_match('/[\r\n\0]/', $value)) {
                continue;   // leer = unverändert lassen; Zeilenumbrüche würden die .env verfälschen
            }
            $values[$key] = $value;
        }
        if ($values === []) {
            return ['set' => [], 'ignored' => $ignored];
        }
        if (! is_file($path)) {
            throw new \RuntimeException('Keine .env vorhanden.');
        }

        $lines = preg_split('/\R/', (string) file_get_contents($path));
        foreach ($values as $key => $value) {
            $new = $key.'='.$this->quote($value);
            $found = false;
            foreach ($lines as $i => $line) {
                if (preg_match('/^\s*'.preg_quote($key, '/').'\s*=/', $line)) {
                    $lines[$i] = $new;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $lines[] = $new;
            }
        }
        file_put_contents($path, rtrim(implode("\n", $lines), "\n")."\n");

        return ['set' => array_keys($values), 'ignored' => $ignored];
    }

    /** Wert so schreiben, dass Leerzeichen, #, $ und Anführungszeichen die .env nicht verändern. */
    private function quote(string $v): string
    {
        return preg_match('/^[A-Za-z0-9._@:\/+-]+$/', $v) ? $v : '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $v).'"';
    }
}
