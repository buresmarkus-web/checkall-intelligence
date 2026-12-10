<?php

namespace App\Modules\FreshRadar\Console;

use App\Mail\SimpleMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/** Sendet eine kurze Testmail an eine angegebene Adresse (Prüfung des Mailversands). Gibt nie Zugangsdaten aus. */
class TestMailCommand extends Command
{
    protected $signature = 'freshradar:testmail {to : Empfängeradresse} {--text=test : Inhalt der Mail (mehrere Zeilen = mehrere Absätze, höchstens 60)} {--betreff= : Betreff und Überschrift (Standard: Testmail)}';

    protected $description = 'Sendet eine Testmail, um den Mailversand zu prüfen';

    public function handle(): int
    {
        $to = (string) $this->argument('to');
        if (Validator::make(['to' => $to], ['to' => ['required', 'email:rfc', 'max:190']])->fails()) {
            $this->error('Ungültige Empfängeradresse.');

            return self::FAILURE;
        }
        $this->line('Versandart: '.config('mail.default').' · Absender: '.config('mail.from.address').' · Server: '.(config('mail.mailers.smtp.host') ?: '–').':'.config('mail.mailers.smtp.port'));
        if (config('mail.default') === 'log') {
            $this->error('Mailversand ist nicht eingerichtet (Versandart „log“). Mail-Secrets in GitHub eintragen und neu deployen.');

            return self::FAILURE;
        }
        try {
            $lines = array_slice(array_values(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 400), preg_split('/\R/', (string) $this->option('text'))), fn ($l) => $l !== '')), 0, 60);
            $title = mb_substr(trim((string) $this->option('betreff')) ?: 'Testmail', 0, 120);
            Mail::to($to)->send(new SimpleMail($title.' – CHECKALL Intelligence', $title, $lines ?: ['test']));
        } catch (\Throwable $e) {
            $msg = preg_replace('/(pass(?:word)?|pwd|secret|token)\s*[=:]\s*\S+/i', '$1=***', \App\Modules\FreshRadar\Services\Credentials::redact($e->getMessage()));
            $this->error('Versand fehlgeschlagen: '.class_basename($e).': '.mb_substr($msg, 0, 300));

            return self::FAILURE;
        }
        $this->info('Gesendet an '.$to);

        return self::SUCCESS;
    }
}
