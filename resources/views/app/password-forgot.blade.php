<!doctype html>
<html lang="de">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Passwort vergessen – CHECKALL Intelligence</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">@include('partials.favicon')
</head>
<body>
<main class="login">
    <h1>Passwort vergessen</h1>
    <p class="sub" style="font-size:17px">Wir senden Ihnen einen Link, über den Sie ein neues Passwort festlegen.</p>
    @if (session('status'))<p style="color:#1C6B30;font-size:15px">{{ session('status') }}</p>@endif
    <form method="post" action="{{ route('password.email') }}">
        @csrf
        <label for="email">E-Mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <p><button class="btn" type="submit" style="width:100%;padding:13px">Link senden</button></p>
    </form>
    <p class="note"><a href="{{ route('login') }}" style="color:var(--accent)">‹ Zur Anmeldung</a></p>
</main>
</body></html>
