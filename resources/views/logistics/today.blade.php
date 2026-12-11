@extends('layouts.app', ['title' => 'Logistik – Heute'])
@php
    $kind = ['worse' => ['Schlechter', '#C0261E'], 'urgency' => ['Handlung geändert', '#C93400'], 'data' => ['Datenlage geändert', '#6E6E73'], 'better' => ['Besser', '#248A3D']];
@endphp
@section('content')
<h1 class="page">Heute · Logistik <span class="beta">Beta</span></h1>
<p class="sub">Wie angespannt sind Straße, Schiene, See, Binnenschiff und Luft? Jede Zahl mit Quelle und Stand; wo es keine Daten gibt, steht „Datenlücke“. Lage nach Methodik {{ $lage['version'] }} · <a href="{{ route('logistics.explain') }}" style="color:var(--accent)">So wird bewertet</a></p>
@include('partials.legend')
<div style="display:flex;flex-wrap:wrap;gap:8px 22px;margin:4px 0 14px;font-size:15px;font-weight:600">@foreach ($lage['modes'] as $k => $m)<span style="display:inline-flex;align-items:center;color:var(--text)">@include('logistics.partials.mode-icon', ['mode' => $k, 'size' => 22]){{ $m['name'] }}</span>@endforeach</div>
<p class="note">Beta: Aktuell sind See (Häfen, Engstellen), Binnenschiff (Rhein, Donau), Straße in Deutschland und – über das Wetter an den Frachtdrehkreuzen – die Luft abgedeckt. Die Schiene folgt, sobald es belastbare Daten gibt.</p>

<h2 class="sec">Meine Routen</h2>
<div class="panel">
@if ($routes === [])
    <p style="margin:0">Hier sehen Sie nur, was für Sie zählt: Legen Sie Ihre Strecken an (z. B. „Hamburg → Wien“ per Lkw) und das Radar zeigt für jede die Lage und die Handlung – ohne Schnittstelle zu Ihrem System. <a href="{{ route('logistics.routes') }}#neu" style="color:var(--accent)">Strecke anlegen ›</a></p>
@else
    @include('logistics.partials.routes-table', ['routes' => $routes, 'routeSeries' => $routeSeries])
    <p class="note" style="margin:10px 0 0"><a href="{{ route('logistics.routes') }}" style="color:var(--accent)">Strecken verwalten ›</a></p>
@endif
</div>

<h2 class="sec">Lage je Verkehrsträger</h2>
<div class="en-cards">@foreach ($lage['modes'] as $r)@include('energy.partials.lage-card', ['r' => $r, 'noVuln' => true, 'series' => $series])@endforeach</div>
<p class="note" style="margin-top:10px">Alle Messwerte mit Quelle und Stand: <a href="{{ route('logistics.modes') }}" style="color:var(--accent)">Verkehrsträger ›</a></p>

<p class="note" style="margin-top:-2px">Export: <a href="{{ route('logistics.export', 'pdf') }}" style="color:var(--accent)">PDF</a> · <a href="{{ route('logistics.export', 'csv') }}" style="color:var(--accent)">{{ __('CSV (Excel)') }}</a> · <a href="{{ route('logistics.compare') }}" style="color:var(--accent)">{{ __('Märkte im Vergleich') }} ›</a></p>

<h2 class="sec">Treibstoff</h2>
<div class="panel">
    <p style="margin:0 0 10px">Lkw und Binnenschiffe fahren überwiegend mit Diesel, Seeschiffe mit Schweröl und Gasöl, das dem Rohölpreis folgt. Der Treibstoffpreis zählt deshalb in der Lage von Straße, Binnenschiff und See mit.</p>
    <div class="en-tiles">
        @foreach ($fuel['diesel'] as $x)
            @if ($x['d'])
                <div class="en-tile"><span class="k">{{ $x['flag'] }} Diesel {{ $x['name'] }}</span><span class="v">{{ number_format($x['d']['value'], 0, ',', '.') }} €/1.000 l</span><span class="d">@include('energy.partials.chg', ['pct' => $x['d']['prev'], 'label' => 'zur Vorwoche'])</span></div>
            @else
                <div class="en-tile gap"><span class="k">{{ $x['flag'] }} Diesel {{ $x['name'] }}</span><span class="v">Datenlücke</span><span class="d note">kein aktueller Preis</span></div>
            @endif
        @endforeach
        @if ($fuel['brent'])
            <div class="en-tile"><span class="k">Rohöl Brent</span><span class="v">{{ number_format($fuel['brent']['value'], 1, ',', '.') }} $/Fass</span><span class="d">@include('energy.partials.chg', ['pct' => $fuel['brent']['m30'], 'label' => 'zu 30 Tagen'])</span></div>
        @else
            <div class="en-tile gap"><span class="k">Rohöl Brent</span><span class="v">Datenlücke</span></div>
        @endif
    </div>
    <p class="note" style="margin:10px 0 0">Quellen: EU Oil Bulletin (Diesel, wöchentlich), FRED/EIA (Brent, täglich). Die Schweiz hat keine freie Dieselpreisreihe (Datenlücke). Ausführlich im EnergyRadar.</p>
</div>

<h2 class="sec">Karte der Stationen</h2>
<div class="panel">
    @if (! collect($nodes)->contains(fn ($n) => $n['status'] !== 'gap'))
        <strong>Datenlücke</strong> – die Messwerte für die Karte sind noch nicht abgerufen. Es werden keine Werte geschätzt.
    @else
        <svg class="wmap" viewBox="0 0 {{ $proj->width() }} {{ $proj->height() }}" role="img" aria-label="Karte der Stationen">
            <rect width="{{ $proj->width() }}" height="{{ $proj->height() }}" class="mapsea"/>
            @foreach ($proj->countries() as $c)<path d="{{ $c['d'] }}" class="mapland" stroke="#D7DCE2" stroke-width=".8" fill-rule="evenodd"/>@endforeach
            @foreach ($nodes as $n)
                <g transform="translate({{ $n['x'] }} {{ $n['y'] }})"><title>{{ $n['name'] }}: {{ $n['text'] }}</title>
                @if ($n['type'] === 'hafen')<rect x="-9" y="-9" width="18" height="18" rx="4" fill="{{ $colors[$n['status']] }}" stroke="#fff" stroke-width="2"/>
                @elseif ($n['type'] === 'luft')<path transform="translate(-12.5 -12.5) scale(1.04)" d="M12 2.8c.9 0 1.4.9 1.4 2v4.3l8 4.6v2l-8-2.2v3.9l2.1 1.6V21l-3.5-1-3.5 1v-1.2l2.1-1.6v-3.9l-8 2.2v-2l8-4.6V4.8c0-1.1.5-2 1.4-2z" fill="{{ $colors[$n['status']] }}" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                @elseif ($n['type'] === 'pegel')<path d="M0 -12 L11 0 L0 12 L-11 0Z" fill="{{ $colors[$n['status']] }}" stroke="#fff" stroke-width="2"/>
                @else<circle r="9" fill="{{ $colors[$n['status']] }}" stroke="#fff" stroke-width="2"/>@endif</g>
            @endforeach
        </svg>
        <div class="legend">
            @php($lg = 'width="16" height="16" viewBox="-12 -12 24 24" style="vertical-align:-3px;margin-right:5px" fill="#86868B"')
            <span><svg {!! $lg !!}><rect x="-9" y="-9" width="18" height="18" rx="4"/></svg>Häfen</span>
            <span><svg {!! $lg !!}><path d="M0 -12 L11 0 L0 12 L-11 0Z"/></svg>Pegel (Rhein, Donau)</span>
            <span><svg {!! $lg !!}><path transform="translate(-12.5 -12.5) scale(1.04)" d="M12 2.8c.9 0 1.4.9 1.4 2v4.3l8 4.6v2l-8-2.2v3.9l2.1 1.6V21l-3.5-1-3.5 1v-1.2l2.1-1.6v-3.9l-8 2.2v-2l8-4.6V4.8c0-1.1.5-2 1.4-2z"/></svg>Flughäfen (Frachtdrehkreuze)</span>
            <span><svg {!! $lg !!}><circle r="9"/></svg>Engstellen auf Seewegen</span></div>
        <div class="legend"><span><i style="background:{{ $colors['ok'] }}"></i>wie üblich</span><span><i style="background:{{ $colors['watch'] }}"></i>beobachten</span><span><i style="background:{{ $colors['high'] }}"></i>erhöht</span><span><i style="background:{{ $colors['crit'] }}"></i>kritisch</span><span><i style="background:{{ $colors['gap'] }}"></i>Datenlücke / nur Anzeige</span></div>
        <p class="note">Häfen und Engstellen: IMF PortWatch (Satelliten-AIS, geschätzt, etwa 1 Woche Verzug). Pegel: WSV (PEGELONLINE) und via donau. Flughäfen: aktuelle Wettermeldungen (METAR) der NOAA. Die Karte zeigt Europa; weiter entfernte Engstellen (z. B. Suezkanal, Hormus) stehen in der Lage der See und unter „Verkehrsträger“.@if ($asof) Stand {{ $asof->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.@endif</p>
    @endif
</div>

<h2 class="sec">Was ist neu seit gestern?</h2>
<div class="panel">
    @if (! $trend['ref'])
        <span class="note">Noch kein Vergleichsstand. Die Änderungen erscheinen, sobald es eine Bewertung gibt, die mindestens 20 Stunden zurückliegt.</span>
    @elseif ($trend['changes'] === [])
        Kein Verkehrsträger hat Stufe oder Handlung gewechselt <span class="note">(verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }})</span>.
    @else
        <ul style="margin:0;padding-left:20px">@foreach ($trend['changes'] as $c)<li><strong>{{ $c['name'] }}</strong> <span class="chip" style="background:{{ $kind[$c['kind']][1] }}18;color:{{ $kind[$c['kind']][1] }}">{{ $kind[$c['kind']][0] }}</span> {{ $c['text'] }}</li>@endforeach</ul>
        <p class="note" style="margin-bottom:0">Verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
    @endif
</div>

<h2 class="sec">Was fehlt noch (ehrlich)</h2>
<div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.6">
    <li><strong>Schiene:</strong> keine offene Schnittstelle für Störungen und Streckensperren (DB, ÖBB, SBB) – bleibt Datenlücke.</li>
    <li><strong>Luft:</strong> die Lage beruht allein auf dem Flughafenwetter; Flugverkehr und Kapazität fehlen (Eurostat nur monatlich mit rund 3 Monaten Verzug, Live-Flugdaten nur nicht-kommerziell frei).</li>
    <li><strong>Frachtraten</strong> (Straße, Container, Luft): nicht frei verfügbar – nur mit Lizenz.</li>
    <li><strong>Österreich und Schweiz (Straße), Alpenübergänge:</strong> folgen in den nächsten Schritten (ASFINAG, opentransportdata.swiss, Blockabfertigung Brenner).</li>
    <li><strong>Grenzwartezeiten, Fahrverbote:</strong> keine freie Quelle gefunden.</li></ul></div>
@endsection
