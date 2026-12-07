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

#[Fillable(['name', 'email', 'password', 'role', 'active'])]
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

    /** Passwort-Zurücksetzen-Mail (deutsch, einfacher Text) statt der Standard-Benachrichtigung. */
    public function sendPasswordResetNotification($token): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\SimpleMail(
            'Passwort zurücksetzen – CHECKALL Intelligence', 'Passwort zurücksetzen',
            ['Für Ihr Konto wurde das Zurücksetzen des Passworts angefordert. Der Link ist 60 Minuten gültig.', 'Wenn Sie das nicht waren, können Sie diese E-Mail ignorieren – Ihr Passwort bleibt unverändert.'],
            'Neues Passwort festlegen', route('password.reset', ['token' => $token, 'email' => $this->email]),
        ));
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
        ];
    }
}
