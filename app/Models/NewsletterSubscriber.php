<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Newsletter-Abonnent. Getrennt von {@see User}; „ist auch Benutzer“ ergibt sich aus der E-Mail-Adresse. */
class NewsletterSubscriber extends Model
{
    public const STATUS = ['pending' => 'Wartet auf Bestätigung', 'active' => 'Angemeldet', 'unsubscribed' => 'Abgemeldet'];

    public const SOURCE = ['website' => 'Startseite', 'konto' => 'Konto', 'admin' => 'Einladung (Admin)'];

    protected $guarded = [];

    protected $casts = ['requested_at' => 'datetime', 'confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];

    private static ?array $activeEmails = null;

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    /** Adressen, die auch ein Benutzerkonto haben. */
    public function scopeAlsoUser(Builder $q): Builder
    {
        return $q->whereRaw('lower(email) in (select lower(email) from users)');
    }

    /** Adressen ohne Benutzerkonto („nur Newsletter“). */
    public function scopeOnlyNewsletter(Builder $q): Builder
    {
        return $q->whereRaw('lower(email) not in (select lower(email) from users)');
    }

    public function isUser(): bool
    {
        return User::whereRaw('lower(email) = ?', [mb_strtolower($this->email)])->exists();
    }

    /** Hat diese Adresse den Newsletter aktuell abonniert? (für die Benutzerliste; je Anfrage einmal geladen) */
    public static function isActiveEmail(string $email): bool
    {
        self::$activeEmails ??= static::where("status", "active")->pluck('email')->map(fn ($e) => mb_strtolower($e))->flip()->all();

        return isset(self::$activeEmails[mb_strtolower($email)]);
    }

    public static function forgetCache(): void
    {
        self::$activeEmails = null;
    }
}
