<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $title ?? 'Obst & Gemüse' }} – CHECKALL Intelligence</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="nav"><div class="wrap">
    <a class="brand" href="{{ route('app.overview') }}"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="Hauptnavigation">
        <a href="{{ route('app.overview') }}" @class(['on' => request()->routeIs('app.overview', 'app.product')])>Obst &amp; Gemüse</a>
        <a href="{{ route('app.decisions') }}" @class(['on' => request()->routeIs('app.decisions')])>Entscheidungen</a>
        <a href="{{ route('app.regions') }}" @class(['on' => request()->routeIs('app.regions')])>Regionen</a>
        <a href="{{ route('app.ai') }}" @class(['on' => request()->routeIs('app.ai')])>KI-Einschätzung</a>
        @if (auth()->user()?->isAdmin())<a href="/admin">Admin</a>@endif
        <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">Abmelden</button></form>
    </nav>
</div></header>
<main class="wrap">
    @yield('content')
    <footer>CHECKALL Intelligence · Jede Zahl mit Quelle und Stand. Fehlt eine Quelle, steht „Datenlücke“ – nie ein Ersatzwert.</footer>
</main>
</body>
</html>
