<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Anmeldung der Benutzerseite. Keine Registrierung: Konten legt der Administrator an. */
class LoginController extends Controller
{
    public function show()
    {
        return Auth::check() ? redirect()->route('app.overview') : view('app.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();

        // Gleiche Fehlermeldung für unbekannt, falsches Passwort und gesperrt (kein Hinweis auf vorhandene Konten).
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->active) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'E-Mail oder Passwort stimmt nicht.']);
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('app.overview'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal');
    }
}
