<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>{{ __('Anmelden – CHECKALL Intelligence') }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">@include('partials.favicon')
</head>
<body>
<main class="login">
    <h1>{{ __('Anmelden') }}</h1>
    <p class="sub" style="font-size:17px">{{ __('CHECKALL Intelligence – Zugang nur auf Anfrage.') }}</p>
    @if (session('status'))<p style="color:#1C6B30;font-size:15px">{{ session('status') }}</p>@endif
    <form method="post" action="{{ route('login.post') }}">
        @csrf
        <label for="email">{{ __('E-Mail') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <label for="password">{{ __('Passwort') }}</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="remember" value="1"> {{ __('Angemeldet bleiben') }}</label>
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <p><button class="btn" type="submit" style="width:100%;padding:13px">{{ __('Anmelden') }}</button></p>
    </form>
    <p class="note"><a href="{{ route('password.request') }}" style="color:var(--accent)">{{ __('Passwort vergessen?') }}</a> · <a href="{{ route('portal') }}#zugang" style="color:var(--accent)">{{ __('Zugang anfragen') }}</a></p>
    <p class="note"><a href="{{ route('portal') }}" style="color:var(--accent)">{{ __('‹ Zur Startseite') }}</a></p>
</main>
</body></html>
