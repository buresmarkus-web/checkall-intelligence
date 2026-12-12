<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>{{ __($title) }} – CHECKALL Intelligence</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">@include('partials.favicon')
</head>
<body>
<main class="login">
    <h1>{{ __($title) }}</h1>
    <p class="sub" style="font-size:17px">{{ __($text) }}</p>
    @if (! empty($unsubscribeUrl))
        <form method="post" action="{{ $unsubscribeUrl }}">@csrf<p><button class="btn" type="submit" style="width:100%;padding:13px">{{ __('Jetzt abmelden') }}</button></p></form>
    @endif
    @if (! empty($emailForm))
        <form method="post" action="{{ route('newsletter.unsubscribe.email') }}">
            @csrf
            <label for="email">{{ __('E-Mail') }}</label>
            <input id="email" name="email" type="email" required autocomplete="email">
            @error('email')<div class="err">{{ $message }}</div>@enderror
            <p><button class="btn" type="submit" style="width:100%;padding:13px">{{ __('Abmeldelink senden') }}</button></p>
        </form>
    @endif
    <p class="note"><a href="{{ route('portal') }}" style="color:var(--accent)">{{ __('‹ Zur Startseite') }}</a></p>
</main>
</body></html>
