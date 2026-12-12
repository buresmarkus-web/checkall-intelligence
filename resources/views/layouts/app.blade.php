<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>{{ $title ?? 'Obst & Gemüse' }} – CHECKALL Intelligence</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@include('partials.favicon')
</head>
<body>
@php
    $radars = collect(config('radars'));
    // Umschalter nur mit den Radaren, die für dieses Konto freigeschaltet sind.
    $available = $radars->whereIn('status', ['available', 'beta'])->filter(fn ($r) => auth()->user()?->canSeeRadar($r['key']));
    // Aktuelle Warengruppe aus der Radar-Registry (heute nur Obst & Gemüse).
    // Seiten über allen Radaren (Startseite, Alarme, Konto, Wetter Europa): kein Radar hervorgehoben, kein Bereichsmenü.
    $neutral = request()->routeIs('app.home', 'app.alerts', 'app.account', 'app.account.*', 'app.weather.europe', 'app.search', 'app.help');
    $current = $neutral ? null : $radars->firstWhere('key', $radarKey ?? 'fresh');
    // Hauptmenü: wenige Punkte. Zusammengehöriges liegt hinter einem Umschalter (Sorten, Regionen).
    $sections = [
        'fresh' => [
            'app.today' => ['Heute', ['app.today']],
            'app.overview' => ['Sorten', ['app.overview', 'app.decisions', 'app.market', 'app.season', 'app.product']],
            'app.regions' => ['Regionen', ['app.regions', 'app.weather', 'app.scenario']],
            'app.actions' => ['Maßnahmen', ['app.actions']],
            'app.ai' => ['KI', ['app.ai']],
        ],
        'supplier' => [
            'supplier.today' => ['Heute', ['supplier.today']],
            'supplier.list' => ['Meine Lieferanten', ['supplier.list']],
            'supplier.countries' => ['Länder', ['supplier.countries']],
            'supplier.diligence' => ['Sorgfaltspflichten', ['supplier.diligence']],
            'supplier.scenario' => ['Szenario', ['supplier.scenario']],
            'supplier.actions' => ['Maßnahmen', ['supplier.actions']],
            'supplier.ai' => ['KI', ['supplier.ai']],
            'supplier.explain' => ['So wird bewertet', ['supplier.explain']],
        ],
        'logistics' => [
            'logistics.today' => ['Heute', ['logistics.today']],
            'logistics.routes' => ['Meine Routen', ['logistics.routes']],
            'logistics.modes' => ['Verkehrsträger', ['logistics.modes']],
            'logistics.scenario' => ['Szenario', ['logistics.scenario']],
            'logistics.compare' => ['Märkte im Vergleich', ['logistics.compare']],
            'logistics.actions' => ['Maßnahmen', ['logistics.actions']],
            'logistics.ai' => ['KI', ['logistics.ai']],
            'logistics.explain' => ['So wird bewertet', ['logistics.explain']],
        ],
        'commodity' => [
            'commodity.today' => ['Heute', ['commodity.today']],
            'commodity.list' => ['Rohstoffe', ['commodity.list', 'commodity.show']],
            'commodity.materials' => ['Materialien', ['commodity.materials']],
            'commodity.horticulture' => ['Gartenbau', ['commodity.horticulture']],
            'commodity.compare' => ['Märkte im Vergleich', ['commodity.compare']],
            'commodity.actions' => ['Maßnahmen', ['commodity.actions']],
            'commodity.ai' => ['KI', ['commodity.ai']],
            'commodity.explain' => ['So wird bewertet', ['commodity.explain']],
        ],
        'energy' => [
            'energy.today' => ['Heute', ['energy.today']],
            'energy.carriers' => ['Energieträger', ['energy.carriers']],
            'energy.compare' => ['Märkte im Vergleich', ['energy.compare']],
            'energy.actions' => ['Maßnahmen', ['energy.actions']],
            'energy.ai' => ['KI', ['energy.ai']],
            'energy.explain' => ['So wird bewertet', ['energy.explain']],
        ],
    ][$current['key'] ?? 'fresh'] ?? [];
    $neutral && $sections = [];
    $switchers = [
        'sorten' => ['app.overview' => 'Liste', 'app.decisions' => 'Entscheidungen', 'app.market' => 'Markt & Relevanz', 'app.season' => 'Saison'],
        'regionen' => ['app.regions' => 'Länder & Klumpen', 'app.weather' => 'Wetter', 'app.scenario' => 'Ausfall-Szenario'],
    ];
    $switch = collect($switchers)->first(fn ($g) => request()->routeIs(...array_keys($g)));
@endphp
<header class="nav"><div class="wrap">
    <a class="brand" href="{{ route('app.home') }}"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="Konto">
        @if (auth()->user()?->isAdmin())<a href="/admin">Admin</a>@endif
        <a href="{{ route('lang', app()->getLocale() === 'en' ? 'de' : 'en') }}" lang="{{ app()->getLocale() === 'en' ? 'de' : 'en' }}">{{ app()->getLocale() === 'en' ? 'DE' : 'EN' }}</a>
        <a href="{{ route('app.weather.europe') }}">{{ __('Wetter Europa') }}</a>
        <a href="{{ route('app.alerts') }}">{{ __('Alarme') }}</a>
        <a href="{{ route('app.help') }}">{{ __('Hilfe') }}</a>
        <a href="{{ route('app.search') }}">{{ __('Suche') }}</a>
        <a href="{{ route('app.account') }}">{{ __('Konto') }}</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">{{ __('Abmelden') }}</button></form>
    </nav>
</div>
<div class="subnav"><div class="wrap">
    @if ($available->count() > 1)
        <div class="radars" aria-label="{{ __('Warengruppe') }}">
            @foreach ($available as $r)<a href="{{ route($r['home']) }}" @class(['on' => ($r['key'] === ($current['key'] ?? null))])>{{ __($r['subtitle']) }}@if ($r['status'] === 'beta')<span class="beta">{{ __('Beta') }}</span>@endif</a>@endforeach
        </div>
    @elseif (! $neutral)
        <strong class="radarname">{{ __($current['subtitle'] ?? 'Obst & Gemüse') }}</strong>@if (($current['status'] ?? '') === 'beta')<span class="beta">{{ __('Beta') }}</span>@endif
    @endif
    @php($marketKeys = auth()->user()?->marketKeys() ?? [])
    @if (count($marketKeys) > 1)
        <div class="markets" aria-label="Markt">
            @foreach ($marketKeys as $mk)@php($mp = config('markets.markets')[$mk])<a href="{{ request()->fullUrlWithQuery(['markt' => $mk]) }}" @class(['on' => $mk === \App\Support\Market::current()]) title="{{ $mp['name'] }}">{{ $mp['flag'] }} {{ $mk }}</a>@endforeach
        </div>
    @endif
    <nav aria-label="{{ __('Bereiche') }}">
        @foreach ($sections as $route => [$label, $routes])
            <a href="{{ route($route) }}" @class(['on' => request()->routeIs(...$routes)])>{{ __($label) }}</a>
        @endforeach
    </nav>
</div></div>
</header>
<main class="wrap">
    @if ($switch)
        <div class="seg switcher" role="tablist" aria-label="Ansicht">@foreach ($switch as $route => $label)<a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)])>{{ $label }}</a>@endforeach</div>
    @endif
    @yield('content')
    <footer><a href="{{ route(['energy' => 'energy.explain', 'commodity' => 'commodity.explain', 'logistics' => 'logistics.explain', 'supplier' => 'supplier.explain'][$radarKey ?? 'fresh'] ?? 'app.explain') }}" style="color:var(--accent)">{{ __('So wird bewertet') }}</a> · <a href="{{ route('app.help') }}#rueckmeldung" style="color:var(--accent)">Rückmeldung</a> · CHECKALL Intelligence · {{ __('Jede Zahl mit Quelle und Stand. Fehlt eine Quelle, steht „Datenlücke“ – nie ein Ersatzwert.') }}@if (($radarKey ?? 'fresh') === 'energy')<br>Strommarktdaten: Energy-Charts, Fraunhofer ISE; Bundesnetzagentur | SMARD.de (CC BY 4.0).@endif @if (($radarKey ?? 'fresh') === 'commodity')<br>Rohstoffpreise: Weltbank, Commodity Price Data (The Pink Sheet); Wechselkurse: EZB.@endif @if (($radarKey ?? 'fresh') === 'supplier')<br>Reisehinweise: Auswärtiges Amt; politische Stabilität: Weltbank (CC BY 4.0); Sanktionsprogramme: Europäische Union; Naturereignisse: GDACS, Erdbeben: USGS; Wetterwarnungen: nationale Wetterdienste (MeteoAlarm); Nachrichten-Hinweise: The GDELT Project.@endif @if (($radarKey ?? 'fresh') === 'logistics')<br>Häfen: IMF PortWatch / UN Global Platform; Wasserstände: WSV (PEGELONLINE), via donau; Verkehr: Die Autobahn GmbH des Bundes; Wetterwarnungen Deutschland: Deutscher Wetterdienst; Länderlage von Start und Ziel: Auswärtiges Amt, Weltbank, Europäische Union, GDACS, USGS.@endif</footer>
</main>
<script>(function(){function o(){var h=location.hash.slice(1);if(!h)return;var e=document.getElementById(h);if(e&&e.tagName==='DETAILS'){e.open=true;e.scrollIntoView();}}o();addEventListener('hashchange',o);})();</script>
</body>
</html>
