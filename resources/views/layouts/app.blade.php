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
@php
    $radars = collect(config('radars'));
    $available = $radars->where('status', 'available');
    // Aktuelle Warengruppe aus der Radar-Registry (heute nur Obst & Gemüse).
    $current = $radars->firstWhere('key', $radarKey ?? 'fresh');
    $sections = [
        'fresh' => [
            'app.today' => 'Heute', 'app.overview' => 'Alle Sorten', 'app.decisions' => 'Entscheidungen', 'app.regions' => 'Regionen', 'app.market' => 'Markt', 'app.weather' => 'Wetter', 'app.actions' => 'Maßnahmen', 'app.ai' => 'KI',
        ],
    ][$current['key'] ?? 'fresh'] ?? [];
@endphp
<header class="nav"><div class="wrap">
    <a class="brand" href="{{ route('app.home') }}"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="Konto">
        @if (auth()->user()?->isAdmin())<a href="/admin">Admin</a>@endif
        <a href="{{ route('app.account') }}">Konto</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">Abmelden</button></form>
    </nav>
</div>
<div class="subnav"><div class="wrap">
    @if ($available->count() > 1)
        <div class="radars" aria-label="Warengruppe">
            @foreach ($available as $r)<a href="{{ route($r['home']) }}" @class(['on' => ($r['key'] === ($current['key'] ?? null))])>{{ $r['subtitle'] }}</a>@endforeach
        </div>
    @else
        <strong class="radarname">{{ $current['subtitle'] ?? 'Obst & Gemüse' }}</strong>
    @endif
    <nav aria-label="Bereiche">
        @foreach ($sections as $route => $label)
            <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route) || ($route === 'app.regions' && request()->routeIs('app.scenario')) || ($route === 'app.overview' && request()->routeIs('app.product'))])>{{ $label }}</a>
        @endforeach
    </nav>
</div></div>
</header>
<main class="wrap">
    @yield('content')
    <footer>CHECKALL Intelligence · Jede Zahl mit Quelle und Stand. Fehlt eine Quelle, steht „Datenlücke“ – nie ein Ersatzwert.</footer>
</main>
</body>
</html>
