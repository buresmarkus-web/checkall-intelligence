<?php

namespace App\Modules\FreshRadar\Console;

use App\Mail\BriefingMail;
use App\Models\User;
use App\Support\WeeklyBriefing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Wochenbriefing. Ohne Freigabe (FRESHRADAR_BRIEFING) wird nichts gesendet. --vorschau zeigt das Briefing eines Benutzers (E-Mail-Adresse) als HTML,
 * --beispiel das Muster mit Platzhalterwerten; beides sendet nie.
 */
class BriefingCommand extends Command
{
    protected $signature = 'freshradar:briefing {--vorschau= : E-Mail-Adresse eines Benutzers: Briefing als HTML ausgeben} {--beispiel : Muster mit Platzhalterwerten als HTML ausgeben}';

    protected $description = 'Sendet das Wochenbriefing an alle, die es wünschen (nur nach Freigabe)';

    public function handle(WeeklyBriefing $b): int
    {
        if ($this->option('beispiel')) {
            $this->line(view('emails.briefing', ['data' => WeeklyBriefing::sample()])->render());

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
        if (! config('freshradar.briefing.enabled')) {
            $this->warn('Wochenbriefing ist nicht freigegeben (FRESHRADAR_BRIEFING) – es wird nichts gesendet.');

            return self::SUCCESS;
        }
        $n = 0;
        foreach (User::where('active', true)->whereNotNull('briefing_radars')->get() as $u) {
            if ($u->briefingRadars() === []) {
                continue;
            }
            try {
                Mail::to($u->email)->send(new BriefingMail($b->forUser($u)));
                $n++;
            } catch (\Throwable $e) {
                report($e);
                $this->error('Versand fehlgeschlagen für ein Konto: '.class_basename($e));
            }
        }
        $this->info("$n Briefings gesendet");

        return self::SUCCESS;
    }
}
