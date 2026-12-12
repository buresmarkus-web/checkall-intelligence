<?php

namespace App\Support;

use App\Mail\SimpleMail;
use App\Models\NewsletterSubscriber;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Newsletter-Anmeldung nach Double-Opt-in: Eintrag „wartet“ → Bestätigungsmail → erst der Klick auf den Link macht ihn aktiv.
 * Abmelden geht immer mit einem Klick (Link mit stabiler Signatur, damit er in jedem späteren Newsletter stehen kann).
 * Links werden mit dem APP_KEY signiert; es gibt keine Token-Spalte in der Datenbank.
 */
class Newsletter
{
    /** Ist das öffentliche Anmeldeformular auf der Startseite freigegeben? Standard: aus (erst nach Datenschutz/Impressum). */
    public static function publicEnabled(): bool
    {
        try {
            return PlatformSetting::get('newsletter_public') === '1';
        } catch (\Throwable) {
            return false;   // Startseite darf nie an der Einstellung scheitern (z. B. Datenbank noch nicht bereit)
        }
    }

    public static function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private static function confirmPayload(NewsletterSubscriber $s): string
    {
        return 'confirm:'.$s->id.':'.($s->requested_at?->timestamp ?? 0);
    }

    public static function confirmUrl(NewsletterSubscriber $s): string
    {
        return route('newsletter.confirm', ['id' => $s->id, 'sig' => self::sign(self::confirmPayload($s))]);
    }

    /** Abmeldelink – bleibt gültig, solange es die Adresse gibt. */
    public static function unsubscribeUrl(NewsletterSubscriber $s): string
    {
        return route('newsletter.unsubscribe', ['id' => $s->id, 'sig' => self::sign('unsub:'.$s->id.':'.$s->email)]);
    }

    public static function validConfirm(NewsletterSubscriber $s, string $sig): bool
    {
        return $s->status === 'pending' && $s->requested_at !== null
            && $s->requested_at->gte(now()->subDays((int) config('newsletter.confirm_days')))
            && hash_equals(self::sign(self::confirmPayload($s)), $sig);
    }

    public static function validUnsubscribe(NewsletterSubscriber $s, string $sig): bool
    {
        return hash_equals(self::sign('unsub:'.$s->id.':'.$s->email), $sig);
    }

    private static function ipHash(?string $ip): ?string
    {
        return $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null;
    }

    /**
     * Anmeldung vormerken (Startseite oder Einladung). Gibt nichts zurück, das verrät, ob die Adresse schon bekannt ist.
     * Bereits angemeldet → nichts passiert. Wartend → Mail erneut, aber nicht öfter als alle 10 Minuten. Abgemeldet → neue Bestätigung nötig.
     */
    public static function request(string $email, ?string $name, string $source, ?string $ip = null): void
    {
        $email = mb_strtolower(trim($email));
        $s = NewsletterSubscriber::where('email', $email)->first();
        if ($s && $s->status === 'active') {
            return;
        }
        if ($s && $s->status === 'pending' && $s->requested_at && $s->requested_at->gt(now()->subMinutes((int) config('newsletter.resend_minutes')))) {
            return;
        }
        $s ??= new NewsletterSubscriber(['email' => $email]);
        $s->fill([
            'name' => $name ? trim($name) : $s->name, 'source' => $source, 'status' => 'pending', 'locale' => app()->getLocale(),
            'consent_version' => config('newsletter.consent_version'), 'consent_ip_hash' => self::ipHash($ip),
            'requested_at' => now(), 'confirmed_at' => null, 'unsubscribed_at' => null,
        ])->save();
        self::sendConfirmation($s);
    }

    public static function sendConfirmation(NewsletterSubscriber $s): bool
    {
        try {
            if (config('mail.default') === 'log') {
                return false;
            }
            Mail::to($s->email)->send(new SimpleMail('Bitte bestätigen Sie Ihre Newsletter-Anmeldung – CHECKALL Intelligence', 'Newsletter: Anmeldung bestätigen', [
                $s->name ? "Guten Tag {$s->name}," : 'Guten Tag,',
                'für diese E-Mail-Adresse wurde der Newsletter von CHECKALL Intelligence angefragt. Mit einem Klick bestätigen Sie die Anmeldung.',
            ], 'Anmeldung bestätigen', self::confirmUrl($s), note: 'Der Link ist '.config('newsletter.confirm_days').' Tage gültig. Wenn Sie sich nicht angemeldet haben, ignorieren Sie diese E-Mail – ohne Bestätigung erhalten Sie nichts, und Ihre Adresse wird automatisch gelöscht.'));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Newsletter-Bestätigung nicht gesendet: '.class_basename($e));

            return false;
        }
    }

    /** Bestätigung per Link. @return bool true = jetzt angemeldet */
    public static function confirm(NewsletterSubscriber $s): bool
    {
        $s->update(['status' => 'active', 'confirmed_at' => now(), 'unsubscribed_at' => null]);
        NewsletterSubscriber::forgetCache();

        return true;
    }

    public static function unsubscribe(NewsletterSubscriber $s): void
    {
        if ($s->status !== 'unsubscribed') {
            $s->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        }
        NewsletterSubscriber::forgetCache();
    }

    /** Angemeldeter Benutzer schaltet den Newsletter selbst ein: die Adresse ist durch die Anmeldung bereits bestätigt. */
    public static function subscribeUser(\App\Models\User $u, ?string $ip = null): NewsletterSubscriber
    {
        $s = NewsletterSubscriber::firstOrNew(['email' => mb_strtolower($u->email)]);
        $wasActive = $s->exists && $s->status === 'active';
        $s->fill(['name' => $s->name ?: $u->name, 'status' => 'active', 'locale' => app()->getLocale(), 'unsubscribed_at' => null]);
        if (! $wasActive) {
            $s->fill(['source' => $s->exists ? $s->source : 'konto', 'consent_version' => config('newsletter.consent_version'), 'consent_ip_hash' => self::ipHash($ip), 'requested_at' => now(), 'confirmed_at' => now()]);
        }
        $s->save();
        NewsletterSubscriber::forgetCache();

        return $s;
    }

    public static function unsubscribeEmail(string $email): void
    {
        $s = NewsletterSubscriber::where('email', mb_strtolower(trim($email)))->first();
        if ($s) {
            self::unsubscribe($s);
        }
    }

    /** Link zum Abmelden per Mail schicken (für „ich finde die Mail nicht mehr“). Nur an angemeldete Adressen. */
    public static function sendUnsubscribeLink(string $email): void
    {
        $s = NewsletterSubscriber::where('email', mb_strtolower(trim($email)))->where('status', 'active')->first();
        if (! $s || config('mail.default') === 'log') {
            return;
        }
        try {
            Mail::to($s->email)->send(new SimpleMail('Newsletter abmelden – CHECKALL Intelligence', 'Newsletter abmelden', [
                'Mit einem Klick melden Sie diese Adresse vom Newsletter von CHECKALL Intelligence ab.',
            ], 'Jetzt abmelden', self::unsubscribeUrl($s), note: 'Wenn Sie das nicht angefordert haben, ignorieren Sie diese E-Mail – es ändert sich nichts.'));
        } catch (\Throwable $e) {
            Log::warning('Newsletter-Abmeldelink nicht gesendet: '.class_basename($e));
        }
    }
}
