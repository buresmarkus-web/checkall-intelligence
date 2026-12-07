<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Passwort vergessen / zurücksetzen / Einladung annehmen (gleicher Ablauf) und Passwort ändern für Angemeldete. */
class PasswordController extends Controller
{
    public function forgot()
    {
        return view('app.password-forgot');
    }

    public function sendLink(Request $request)
    {
        $d = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $d['email'])->where('active', true)->first();
        if ($user) {
            Password::broker('users')->sendResetLink(['email' => $user->email]);   // Drosselung durch den Broker (60 s)
        }

        // Immer dieselbe Antwort: verrät nicht, ob es das Konto gibt.
        return back()->with('status', 'Wenn zu dieser Adresse ein Konto besteht, haben wir einen Link zum Festlegen eines neuen Passworts gesendet.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('app.password-reset', ['token' => $token, 'email' => $request->query('email'), 'invite' => $request->boolean('einladung')]);
    }

    public function reset(Request $request)
    {
        $d = $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ], ['password.confirmed' => 'Die beiden Passwörter stimmen nicht überein.', 'password.min' => 'Das Passwort braucht mindestens 10 Zeichen.']);

        $broker = $request->boolean('einladung') ? 'invitations' : 'users';
        $status = Password::broker($broker)->reset(
            ['email' => $d['email'], 'password' => $d['password'], 'password_confirmation' => $d['password'], 'token' => $d['token']],
            function (User $user, string $password) {
                abort_unless($user->active, 403);
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Passwort gespeichert. Sie können sich jetzt anmelden.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Der Link ist ungültig oder abgelaufen. Bitte unter „Passwort vergessen?“ einen neuen anfordern.']);
    }

    public function account()
    {
        return view('app.account');
    }

    public function change(Request $request)
    {
        $d = $request->validate([
            'current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', PasswordRule::min(10), 'different:current_password'],
        ], ['current_password.current_password' => 'Das aktuelle Passwort stimmt nicht.', 'password.confirmed' => 'Die beiden neuen Passwörter stimmen nicht überein.',
            'password.min' => 'Das Passwort braucht mindestens 10 Zeichen.', 'password.different' => 'Das neue Passwort muss sich vom aktuellen unterscheiden.']);

        $request->user()->forceFill(['password' => $d['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();
        Auth::login($request->user());   // Sitzung bleibt, Erinnerungs-Token ist erneuert

        return back()->with('status', 'Passwort geändert.');
    }
}
