<?php

namespace App\Modules\FreshRadar\Console;

use App\Mail\BriefingMail;
use App\Models\User;
use App\Support\WeeklyBriefing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * Wochenbriefing. Ohne Freigabe (FRESHRADAR_BRIEFING) wird nichts gesendet. --vorschau zeigt das Briefing eines Benutzers (E-Mail-Adresse) als HTML,
 * --beispiel das Muster mit Platzhalterwerten; beides sendet nie.
 */
class BriefingCommand extends Command
{
    protected $signature = 'freshradar:briefing {--vorschau= : E-Mail-Adresse eines Benutzers: Briefing als HTML ausgeben} {--beispiel : Muster mit Platzhalterwerten als HTML ausgeben} {--jetzt= : E-Mail-Adresse eines Kontos: das echte Briefing mit aktuellen Daten sofort an dieses Konto senden (alle seine Radare, wenn keine gewählt sind)} {--nochmal : Auch senden, wenn für diese Kalenderwoche schon an alle gesendet wurde} {--beispiel-an= : Muster (Platzhalterwerte, als Beispieldarstellung gekennzeichnet) an diese Adresse senden}';

    protected $description = 'Sendet das Wochenbriefing an alle, die es wünschen (nur nach Freigabe)';

    public function handle(WeeklyBriefing $b): int
    {
        if ($to = $this->option('beispiel-an')) {
            if (Validator::make(['to' => $to], ['to' => ['required', 'email:rfc', 'max:190']])->fails()) {
                $this->error('Ungültige Empfängeradresse.');

                return self::FAILURE;
            }
            if (config('mail.default') === 'log') {
                $this->error('Mailversand ist nicht eingerichtet (Versandart „log“).');

                return self::FAILURE;
            }
            try {
                Mail::to($to)->send(new BriefingMail(WeeklyBriefing::sample()));
            } catch (\Throwable $e) {
                $this->error('Versand fehlgeschlagen: '.class_basename($e));

                return self::FAILURE;
            }
            $this->info('Muster gesendet an '.$to);

            return self::SUCCESS;
        }
        if ($this->option('beispiel')) {
            $this->line(view('emails.briefing', ['data' => WeeklyBriefing::sample()])->render());

            return self::SUCCESS;
        }
        if ($mail = $this->option('jetzt')) {
            $u = User::where('email', $mail)->where('active', true)->first();
            if (! $u) {
                $this->error('Kein aktives Konto mit dieser Adresse.');

                return self::FAILURE;
            }
            $data = $b->forUser($u, $u->briefingRadars() ?: \App\Support\Radars::of($u));   // nur für diesen einen Versand: ohne Auswahl alle freigeschalteten Radare
            if ($data['sections'] === []) {
                $this->error('Das Konto hat kein freigeschaltetes Radar.');

                return self::FAILURE;
            }
            try {
                Mail::to($u->email)->locale($u->locale ?: 'de')->send(new BriefingMail($data));
            } catch (\Throwable $e) {
                $this->error('Versand fehlgeschlagen: '.class_basename($e));

                return self::FAILURE;
            }
            $this->info('Briefing gesendet an '.$u->email.' (Bereiche: '.implode(', ', array_column($data['sections'], 'label')).')');

            return self::SUCCESS;
        }
        if ($mail = $this->option('vorschau')) {
            $u = User::where('email', $mail)->first();
            if (! $u) {
                $this->error('Benutzer nicht gefunden.');

                return self::FAILURE;
            }
            $this->line(view('emails.briefing', ['data' => $b->forUser($u)])->render());

            return self::SUCCESS;
        }
        if (! \App\Models\PlatformSetting::briefingEnabled()) {
            $this->warn('Wochenbriefing ist nicht freigegeben (FRESHRADAR_BRIEFING) – es wird nichts gesendet.');

            return self::SUCCESS;
        }
        // Doppelversand verhindern: GitHub startet geplante Läufe manchmal sehr spät oder mehrfach – pro Kalenderwoche geht es nur einmal an alle.
        $week = now('Europe/Vienna')->isoWeekYear().'-'.str_pad((string) now('Europe/Vienna')->isoWeek, 2, '0', STR_PAD_LEFT);
        if (! $this->option('nochmal') && \App\Models\PlatformSetting::get('briefing_last_week') === $week) {
            $this->warn("Für Kalenderwoche $week wurde das Briefing schon gesendet – nichts zu tun (--nochmal erzwingt es).");

            return self::SUCCESS;
        }
        \App\Models\PlatformSetting::put('briefing_last_week', $week);
        $n = 0;
        foreach (User::where('active', true)->whereNotNull('briefing_radars')->get() as $u) {
            if ($u->briefingRadars() === []) {
                continue;
            }
            try {
                foreach ($u->briefingMarkets() as $m) {   // je gewähltem Markt eine eigene Mail
                    Mail::to($u->email)->locale($u->locale ?: 'de')->send(new BriefingMail($b->forUser($u, null, $m)));
                    $n++;
                }
            } catch (\Throwable $e) {
                report($e);
                $this->error('Versand fehlgeschlagen für ein Konto: '.class_basename($e));
            }
        }
        $this->info("$n Briefings gesendet");

        return self::SUCCESS;
    }
}
