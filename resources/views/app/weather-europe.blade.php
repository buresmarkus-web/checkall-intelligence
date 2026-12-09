@extends('layouts.app', ['title' => 'Wetter Europa'])
@php
    use App\Modules\FreshRadar\Services\EuropeWeatherMap as E;
    use App\Modules\FreshRadar\Services\WeatherMap;
    $proj = $m['proj'];
    $q = fn (array $o) => route('app.weather.europe', array_merge($sel, $o)) . '#karte';
@endphp
@section('content')
<h1 class="page">{{ __('Wetter Europa') }}</h1>
<p class="sub">Temperatur und Niederschlag in ganz Europa – mit den wichtigen Meldungen als Pin direkt auf der Karte.</p>

<section id="karte" class="mapbox">
    <div class="maptools">
        <div class="seg">@foreach (['temp' => 'Temperatur', 'regen' => 'Niederschlag'] as $k => $l)<a href="{{ $q(['wert' => $k]) }}" @class(['on' => $sel['wert'] === $k])>{{ $l }}</a>@endforeach</div>
        <div class="seg">@foreach (WeatherMap::WHEN as $k => $l)<a href="{{ $q(['zeit' => $k]) }}" @class(['on' => $sel['zeit'] === (string) $k])>{{ $l }}</a>@endforeach</div>
        <div class="seg"><a href="{{ $q(['meldungen' => $sel['meldungen'] === '1' ? '0' : '1']) }}" @class(['on' => $sel['meldungen'] === '1'])>Wichtige Meldungen {{ $sel['meldungen'] === '1' ? 'an' : 'aus' }}</a></div>
    </div>

    @if ($m['withData'] === 0)
        <div class="panel" style="margin:0"><strong>Datenlücke</strong><p class="note" style="margin:6px 0 0">Die Wetterdaten für Europa sind noch nicht abgerufen. Es werden keine Werte geschätzt.</p></div>
    @else
        <svg class="wmap" viewBox="0 0 {{ $proj->width() }} {{ $proj->height() }}" role="img" aria-label="Wetterkarte Europa {{ $sel['wert'] === 'regen' ? 'Niederschlag' : 'Temperatur' }}">
            <rect width="{{ $proj->width() }}" height="{{ $proj->height() }}" class="mapsea"/>
            @foreach ($proj->countries() as $c)<path d="{{ $c['d'] }}" class="mapland" stroke="#D7DCE2" stroke-width=".8" fill-rule="evenodd"/>@endforeach
            @foreach ($m['points'] as $pt)
                <g><title>{{ $pt['label'] }}: {{ $pt['value'] === null ? 'Datenlücke ('.$pt['gap'].')' : number_format($pt['value'], 1, ',', '.').' '.$m['unit'] }}</title>
                    <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="13" fill="{{ $pt['color'] }}" fill-opacity=".88" stroke="#fff" stroke-width="1.5"/>
                    @if ($pt['value'] !== null)<text x="{{ $pt['x'] }}" y="{{ $pt['y'] + 4 }}" text-anchor="middle" style="font-size:11px;font-weight:700;fill:#1D1D1F;pointer-events:none">{{ number_format($pt['value'], 0, ',', '.') }}</text>@endif
                </g>
            @endforeach
            @foreach ($m['pins'] as $p)
                <g transform="translate({{ $p['x'] }} {{ $p['y'] }}) scale(1.25)"><title>{{ $p['text'] }}</title>
                    <path d="M0 0 C-12 -16 -14 -30 0 -40 C14 -30 12 -16 0 0Z" fill="{{ E::SEVERITY_COLOR[$p['level']] }}" stroke="#fff" stroke-width="2"/>
                    <circle cx="0" cy="-27" r="9" fill="#fff"/><text x="0" y="-23" text-anchor="middle" style="font-size:11px;font-weight:800;fill:#1D1D1F">{{ $p['n'] }}</text></g>
            @endforeach
        </svg>
        <div class="legend">@foreach ($m['legend'] as $l)<span><i style="background:{{ $l['color'] }}"></i>{{ $l['label'] }}</span>@endforeach<span><i style="background:#C7C7CC"></i>Datenlücke</span></div>
        @if ($sel['meldungen'] === '1')
            <div class="legend"><span><i style="background:#F2B400;border-radius:50%"></i>Pin gelb = Hinweis</span><span><i style="background:#F07F1A;border-radius:50%"></i>orange = wichtig</span><span><i style="background:#D63A2F;border-radius:50%"></i>rot = kritisch</span></div>
        @endif
        <p class="note">
            {{ $sel['wert'] === 'regen' ? ($sel['zeit'] === 'aktuell' ? 'Niederschlag heute (mm)' : 'Niederschlagssumme der nächsten '.$sel['zeit'].' Tage (mm)') : ($sel['zeit'] === 'aktuell' ? 'Aktuelle Temperatur (°C)' : 'Höchste Tagestemperatur in den nächsten '.$sel['zeit'].' Tagen (°C)') }} je Ort.
            Vorhersage (Modellwerte), keine Messung; je weiter in die Zukunft, desto unsicherer. Quelle: Wetterdaten von Open-Meteo.com (CC BY 4.0)@if ($m['asof']) · Stand {{ $m['asof']->format('d.m.Y H:i') }}@endif.
            @if (($m['plan'] ?? null) === 'free') <strong>Hinweis:</strong> kostenloser Zugang, nur für nicht-kommerzielle Nutzung.@endif
        </p>
    @endif
</section>

@if ($sel['meldungen'] === '1')
<h2 class="sec">Wichtige Meldungen</h2>
<div class="panel">
    <p class="note" style="margin:0 0 6px">Nur belegte Meldungen: amtliche Warnungen (MeteoAlarm), Ereignisse (GDACS), Schnellwarnungen (RASFF) und auffälliger Schiffsverkehr (IMF PortWatch). Die Nummer entspricht dem Pin auf der Karte.</p>
    @forelse ($m['pins'] as $p)
        <div style="display:flex;gap:14px;padding:14px 0;border-top:1px solid var(--line2)">
            <b style="flex:0 0 28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;background:{{ E::SEVERITY_COLOR[$p['level']] }}">{{ $p['n'] }}</b>
            <div><strong>{{ $p['kind'] }}</strong> <span class="chip" style="border:1px solid {{ E::SEVERITY_COLOR[$p['level']] }};background:{{ E::SEVERITY_COLOR[$p['level']] }}22;color:#1D1D1F">{{ E::SEVERITY_LABEL[$p['level']] }}</span>
                <p style="margin:4px 0">{{ $p['text'] }}</p>
                <span class="note">Quelle: {{ $p['source'] }} · Stand {{ $p['asof']?->timezone('Europe/Vienna')->format('d.m.Y H:i') ?? '–' }}@if ($p['url']) · <a href="{{ $p['url'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Quelle öffnen</a>@endif</span></div>
        </div>
    @empty
        <p style="margin:8px 0 0">Aktuell liegt keine wichtige Meldung vor (Warnstufe gelb oder höher, Ereignis, auffälliger Seeweg). Ein Land ohne amtlichen Warnfeed gilt dabei als „nicht abgedeckt“, nicht als „keine Warnung“.</p>
    @endforelse
</div>

@if ($m['news'])
    <h2 class="sec">Nachrichten mit Quellenbeleg</h2>
    <div class="panel">
        @foreach ($m['news'] as $n)
            <div style="padding:12px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}"><strong>{{ $n['title'] }}</strong> <span class="note">· {{ $n['radar'] }}</span>
                <p style="margin:4px 0">{{ $n['summary'] }}</p>
                <span class="note">KI-gestützt, mit Quellenbeleg · <a href="{{ $n['url'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Quelle öffnen</a>{{ ! empty($n['published']) ? ' · '.$n['published'] : '' }}</span></div>
        @endforeach
        <p class="note" style="margin:8px 0 0">Nachrichten haben keinen festen Ort und stehen deshalb ohne Pin hier. Sie sind nicht Teil der Lage.</p>
    </div>
@endif
@endif
@endsection
