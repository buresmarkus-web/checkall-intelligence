@extends('layouts.app', ['title' => 'Wetter'])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $colors = Labels::LEVEL_COLOR;
@endphp
@section('content')
<h1 class="page">Wetter</h1>
<p class="sub">Wetterlage in den Ländern, aus denen unsere Ware gerade kommt. Amtliche Warnungen, wo es sie gibt – sonst eine Vorhersage, klar als <strong>nicht amtlich</strong> gekennzeichnet.</p>

@php
    use App\Modules\FreshRadar\Services\WeatherMap;
    $q = fn (array $o) => route('app.weather', array_merge($sel, $o)) . '#karte';
    $proj = $map['proj'];
@endphp
<section id="karte" class="mapbox">
    <div class="maptools">
        <div class="seg">@foreach (WeatherMap::WHEN as $k => $l)<a href="{{ $q(['zeit' => $k]) }}" @class(['on' => $sel['zeit'] === (string) $k])>{{ $l }}</a>@endforeach</div>
        <div class="seg">@foreach (WeatherMap::VALUE as $k => $l)<a href="{{ $q(['wert' => $k]) }}" @class(['on' => $sel['wert'] === $k])>{{ $l }}</a>@endforeach</div>
        <div class="seg">@foreach (WeatherMap::MAPS as $k => [$f, $l])<a href="{{ $q(['karte' => $k]) }}" @class(['on' => $sel['karte'] === $k])>{{ $l }}</a>@endforeach</div>
    </div>

    @if ($map['withData'] === 0)
        <div class="panel" style="margin:0"><strong>Datenlücke</strong><p class="note" style="margin:6px 0 0">Die Wetterdaten für die Karte sind noch nicht abgerufen. Im Admin unter „Datenquellen“ bei Open-Meteo „Jetzt abrufen“ klicken.</p></div>
    @else
        <svg class="wmap" viewBox="0 0 {{ $proj->width() }} {{ $proj->height() }}" role="img" aria-label="Wetterkarte {{ WeatherMap::VALUE[$sel['wert']] }} {{ WeatherMap::WHEN[$sel['zeit']] }}">
            <rect width="{{ $proj->width() }}" height="{{ $proj->height() }}" class="mapsea"/>
            @foreach ($proj->countries() as $c)<path d="{{ $c['d'] }}" class="mapland" stroke="#D7DCE2" stroke-width=".8" fill-rule="evenodd"><title>{{ $c['name'] }}</title></path>@endforeach
            @foreach ($map['points'] as $pt)
                <g>
                    <title>{{ $pt['label'] }}: {{ $pt['value'] === null ? 'Datenlücke ('.\App\Modules\FreshRadar\Risk\Labels::neutral($pt['gap']).')' : number_format($pt['value'], 1, ',', '.').' '.$map['unit'] }}{{ $pt['products'] ? ' · '.implode(', ', array_slice($pt['products'], 0, 6)) : '' }}</title>
                    <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="{{ $pt['active'] ? 9 : 5.5 }}" fill="{{ $pt['color'] }}" stroke="{{ $pt['active'] ? '#1D1D1F' : '#fff' }}" stroke-width="{{ $pt['active'] ? 2 : 1.5 }}"/>
                    @if ($pt['active'] && $pt['value'] !== null)<text x="{{ $pt['x'] }}" y="{{ $pt['y'] + 21 }}" text-anchor="middle" class="wlabel">{{ number_format($pt['value'], 0, ',', '.') }}</text>@endif
                </g>
            @endforeach
        </svg>
        <div class="legend">@foreach ($map['legend'] as $l)<span><i style="background:{{ $l['color'] }}"></i>{{ $l['label'] }}</span>@endforeach<span><i style="background:#C7C7CC"></i>Datenlücke</span></div>
        <p class="note">
            {{ $sel['wert'] === 'regen' ? ($sel['zeit'] === 'aktuell' ? 'Regenmenge heute' : 'Regensumme der nächsten '.$sel['zeit'].' Tage') : ($sel['zeit'] === 'aktuell' ? 'Aktuelle Temperatur' : 'Höchste Tagestemperatur in den nächsten '.$sel['zeit'].' Tagen') }}
            je Herkunftsregion. Dunkel umrandet = Region, aus der gerade Ware kommt. Vorhersage (Modellwerte), keine Messung. Je weiter in die Zukunft, desto unsicherer.
            Quelle: Wetterdaten von Open-Meteo.com (CC BY 4.0)@if ($map['asof']) · Stand {{ $map['asof']->format('d.m.Y H:i') }}@endif.
            @if (($map['plan'] ?? null) === 'free') <strong>Hinweis:</strong> kostenloser Zugang, nur für nicht-kommerzielle Nutzung.@endif
        </p>

        <details class="panel" style="margin-top:12px"><summary style="cursor:pointer;font-weight:600">Werte je Region ({{ count($map['points']) }})</summary>
            <div class="fc" style="margin-top:10px">
            @foreach ($map['points'] as $pt)
                <div class="fcrow"><b>{{ $pt['label'] }}</b><span>{!! $pt['value'] === null ? '<span class="gap">Datenlücke · '.e(\App\Modules\FreshRadar\Risk\Labels::neutral($pt['gap'])).'</span>' : e(number_format($pt['value'], 1, ',', '.').' '.$map['unit']) !!}{{ $pt['products'] ? ' · '.implode(', ', array_slice($pt['products'], 0, 5)) : '' }}</span></div>
            @endforeach
            </div>
        </details>
    @endif
</section>

<h2 class="sec">Warnungen und Vorhersage je Land</h2>
@forelse ($countries as $c)
    @php($col = $colors[$c['level'] ?? 'unclear'] ?? '#6E6E73')
    <section class="panel">
        <div class="head">
            <h2>{{ Labels::flag($c['iso']) }} {{ $c['name'] }}</h2>
            @if ($c['kind'] === 'gap')<span class="chip" style="background:#6E6E7318;color:#6E6E73">Datenlücke</span>
            @else<span class="chip" style="background:{{ $col }}18;color:{{ $col }}">{{ $c['label'] }}</span>@endif
        </div>

        @if ($c['kind'] === 'official')
            <p>@if ($c['active'] > 0){{ $c['active'] }} aktive Warnung(en){{ ! empty($c['types']) ? ': '.implode(', ', array_slice($c['types'], 0, 5)) : '' }}.@else Zurzeit keine gültigen Wetterwarnungen.@endif
                @if ($c['next48'] > 0) Weitere {{ $c['next48'] }} in den nächsten 48 Stunden.@endif</p>
            @if (! empty($c['areas']) && $c['active'] > 0)<p class="note">Gebiete: {{ implode(', ', $c['areas']) }}</p>@endif
        @elseif ($c['kind'] === 'forecast')
            <div class="fc">
            @foreach ($c['regions'] as $r)
                @if (isset($r['gap']))
                    <div class="fcrow"><b>{{ $r['label'] }}</b><span class="gap">Datenlücke · {{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['gap']) }}</span></div>
                @else
                    <div class="fcrow"><b>{{ $r['label'] }}</b>
                        <span>{{ number_format($r['tmin'], 0, ',', '.') }} bis {{ number_format($r['tmax'], 0, ',', '.') }} °C · Wind bis {{ $r['wind_kmh'] }} km/h
                            @if ($r['frost'] > 0) · <b style="color:#0071E3">Frost an {{ $r['frost'] }} Tag(en)</b>@endif
                            @if ($r['heat'] > 0) · <b style="color:#C93400">Hitze ≥ 35 °C an {{ $r['heat'] }} Tag(en)</b>@endif</span></div>
                @endif
            @endforeach
            </div>
            <p class="note">Vorhersage für 7 Tage, nicht amtlich. Für dieses Land liefert MeteoAlarm keine Warnungen.</p>
        @else
            <p class="gap">{{ \App\Modules\FreshRadar\Risk\Labels::neutral($c['text']) }}</p>
        @endif

        @if (! empty($c['regional']))
            <div class="fc" style="margin-top:8px">
            @foreach ($c['regional'] as $g)
                <div class="fcrow"><b>{{ $g['municipality'] }}</b><span>{{ $g['count'] > 0 ? $g['count'].' regionale Warnung(en)'.($g['texts'] ? ': '.implode(' · ', $g['texts']) : '') : 'keine regionalen Warnungen' }}</span></div>
            @endforeach
            </div>
            <p class="note">Regional: GeoSphere Austria (ergänzend, nicht im Score).</p>
        @endif

        <p class="note" style="margin-top:10px">Quelle: {{ $c['source'] ?? '' }}@if (! empty($c['asof'])) · Stand {{ $c['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>
        <div class="prodchips" style="margin-top:8px">
            @foreach ($c['products'] as $p)<a href="{{ route('app.product', $p->key) }}">{{ $p->name_de }}</a>@endforeach
        </div>
    </section>
@empty
    <div class="panel">Noch keine Berechnung vorhanden.</div>
@endforelse

<div class="panel"><strong>Noch nicht enthalten</strong>
    <p class="note" style="margin:6px 0 0">Beobachtetes Wetter der letzten Wochen (Rückblick) ist nicht angebunden. Die Karte zeigt Vorhersage, keine Messung.</p></div>

@include('partials.dwd-table')
@endsection
