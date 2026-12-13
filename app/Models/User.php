<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'active', 'radars', 'markets', 'default_market', 'briefing_radars', 'briefing_markets'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Zugang zum Admin-Bereich nur für aktive Administratoren. Konten legt nur der Administrator an
     * (keine Selbstregistrierung). Benutzer ('user') sehen nur die Benutzerseite unter /app.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    /**
     * Beim Löschen bleibt nichts zurück: Zugangsanfragen dieser Person (Name, Firma, E-Mail, Interesse), offene Passwort- und Einladungs-Links
     * und laufende Sitzungen werden mitgelöscht. Maßnahmen und Merkliste entfernt die Datenbank über die Verknüpfung.
     */
    protected static function booted(): void
    {
        static::deleting(function (self $user) {
            \App\Models\AccessRequest::where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email))->delete();
            \Illuminate\Support\Facades\DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->email)->delete();
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            \App\Modules\FreshRadar\Models\Action::where('user_id', $user->id)->delete();
            \App\Modules\FreshRadar\Models\Watch::where('user_id', $user->id)->delete();
        });
    }

    /** Passwort-Zurücksetzen-Mail (deutsch, einfacher Text) statt der Standard-Benachrichtigung. */
    public function sendPasswordResetNotification($token): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\SimpleMail(
            'Passwort zurücksetzen – CHECKALL Intelligence', 'Passwort zurücksetzen',
            ['Für Ihr Konto wurde das Zurücksetzen des Passworts angefordert. Der Link ist 60 Minuten gültig.', 'Wenn Sie das nicht waren, können Sie diese E-Mail ignorieren – Ihr Passwort bleibt unverändert.'],
            'Neues Passwort festlegen', route('password.reset', ['token' => $token, 'email' => $this->email]),
        ));
    }

    /** Schlüssel der Radare, die dieses Konto sehen darf. Administratoren: alle. Benutzer: nur die vom Administrator angehakten. */
    public function radarKeys(): array
    {
        if ($this->isAdmin()) {
            return array_column(config('radars'), 'key');
        }

        return array_values(array_filter((array) $this->radars, 'is_string'));
    }

    /** Märkte des Wochenbriefings (je Markt eine eigene Mail): Auswahl des Kunden, begrenzt auf seine Märkte; ohne Auswahl nur der erste Markt. */
    public function briefingMarkets(): array
    {
        $own = $this->marketKeys();
        $chosen = array_values(array_filter($own, fn ($m) => in_array($m, (array) $this->briefing_markets, true)));

        return $chosen !== [] ? $chosen : array_slice($own, 0, 1);
    }

    /** Radare, für die dieses Konto das Wochenbriefing bekommt (Wunsch des Kunden oder Einstellung des Administrators), begrenzt auf freigeschaltete Radare. */
    public function briefingRadars(): array
    {
        return array_values(array_filter(\App\Support\Radars::customer(), fn ($r) => in_array($r, (array) $this->briefing_radars, true) && $this->canSeeRadar($r)));
    }

    /** Märkte (AT, DE, CH), die dieses Konto sehen darf. Administratoren: alle. Benutzer: die angehakten, ohne Auswahl Österreich. */
    public function marketKeys(): array
    {
        $all = \App\Support\Market::keys();
        if ($this->isAdmin()) {
            return $all;
        }
        $own = array_values(array_intersect($all, array_filter((array) $this->markets, 'is_string')));

        return $own === [] ? [(string) config('markets.default', 'AT')] : $own;
    }

    /** Markt, mit dem das Konto startet. */
    public function startMarket(): string
    {
        $keys = $this->marketKeys();

        return in_array($this->default_market, $keys, true) ? $this->default_market : $keys[0];
    }

    public function canSeeRadar(string $key): bool
    {
        return $this->active && in_array($key, $this->radarKeys(), true);
    }

    public function isAdmin(): bool
    {
        return $this->active && $this->role === 'admin';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'briefing_radars' => 'array',
            'briefing_markets' => 'array',
            'radars' => 'array',
            'markets' => 'array',
        ];
    }
}
