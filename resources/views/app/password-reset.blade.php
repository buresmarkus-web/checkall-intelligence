<!doctype html>
<html lang="de">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>{{ $invite ? 'Passwort festlegen' : 'Neues Passwort' }} – CHECKALL Intelligence</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">@include('partials.favicon')
</head>
<body>
<main class="login">
    <h1>{{ $invite ? 'Passwort festlegen' : 'Neues Passwort' }}</h1>
    <p class="sub" style="font-size:17px">{{ $invite ? 'Willkommen! Legen Sie Ihr persönliches Passwort fest.' : 'Legen Sie ein neues Passwort fest.' }} Mindestens 10 Zeichen.</p>
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if ($invite)<input type="hidden" name="einladung" value="1">@endif
        <label for="email">E-Mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username">
        <label for="password">Neues Passwort</label>
        <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
        <label for="password_confirmation">Passwort wiederholen</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password">
        @error('email')<div class="err">{{ $message }}</div>@enderror
        @error('password')<div class="err">{{ $message }}</div>@enderror
        <p><button class="btn" type="submit" style="width:100%;padding:13px">Passwort speichern</button></p>
    </form>
</main>
</body></html>
