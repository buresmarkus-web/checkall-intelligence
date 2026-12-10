@extends('layouts.app', ['title' => 'Logistik – Verkehrsträger'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $pct = fn ($v) => $v === null ? '–' : ($v > 0 ? '+' : '').number_format($v, 1, ',', '.').' %';
    $at = fn ($o) => $o ? \Illuminate\Support\Carbon::parse($o)->timezone('Europe/Vienna')->format('d.m.Y H:i') : '–';
    $state = ['low' => 'niedrig', 'normal' => 'normal', 'high' => 'hoch', 'unknown' => 'keine Einstufung'];
@endphp
@section('content')
<h1 class="page">Verkehrsträger</h1>
<p class="sub">Alle Messwerte hinter der Lage – jeder mit Quelle und Stand. Ein „–“ heißt: keine Vergleichsbasis oder keine Daten, nicht „unverändert“.</p>

<h2 class="sec">See – Häfen</h2>
<div class="panel"><div class="en-scroll"><table class="en-table">
    <thead><tr><th>Hafen</th><th class="num">Schiffsanläufe je Tag (7-Tage-Schnitt)</th><th class="num">zu den 28 Tagen davor</th><th class="num">davon Containerschiffe</th><th>Stand der Daten</th></tr></thead>
    <tbody>@forelse ($ports as $p)
        <tr><td><strong>{{ $p['name'] }}</strong>@if (! empty($p['flag'])) <span class="chip" style="background:#C9340018;color:#C93400">auffällig</span>@endif</td><td class="num">{{ $fmt($p['avg7'], 1) }}</td><td class="num">{{ $pct($p['dev28_pct']) }}</td><td class="num">{{ $fmt($p['container_avg7'], 1) }}</td><td>{{ \Illuminate\Support\Carbon::parse($p['last_day'])->format('d.m.Y') }}</td></tr>
    @empty<tr><td colspan="5" class="note">Datenlücke – keine Hafendaten abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: IMF PortWatch / UN Global Platform (Satelliten-AIS, geschätzt, etwa 1 Woche Verzug). Auffällig = Rückgang um mindestens {{ config('freshradar.sources.portwatch_ports.thresholds.drop_pct') }} % bei mindestens {{ config('freshradar.sources.portwatch_ports.thresholds.min_calls') }} Anläufen je Tag im Schnitt.</p></div>

<h2 class="sec">See – Engstellen</h2>
<div class="panel"><div class="en-scroll"><table class="en-table">
    <thead><tr><th>Engstelle</th><th class="num">Durchfahrten je Tag (7-Tage-Schnitt)</th><th class="num">zu den 28 Tagen davor</th><th class="num">zum Vorjahr</th></tr></thead>
    <tbody>@forelse ($chokepoints as $c)
        <tr><td><strong>{{ $c['label'] }}</strong>@if (! empty($c['flag'])) <span class="chip" style="background:#C9340018;color:#C93400">auffällig</span>@endif</td><td class="num">{{ $fmt($c['avg7'], 1) }}</td><td class="num">{{ $pct($c['dev28']) }}</td><td class="num">{{ $pct($c['dev_year']) }}</td></tr>
    @empty<tr><td colspan="4" class="note">Datenlücke – keine Engstellen-Daten abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: IMF PortWatch (Satelliten-AIS, geschätzt).</p></div>

<h2 class="sec">Binnenschiff – Wasserstände</h2>
<div class="panel"><div class="en-scroll"><table class="en-table">
    <thead><tr><th>Pegel</th><th>Gewässer</th><th class="num">Wasserstand</th><th class="num">gleichwertiger Wasserstand (GlW)</th><th>Einstufung der Verwaltung</th><th>Vorhersage</th><th>Stand</th></tr></thead>
    <tbody>@forelse ($gauges as $g)
        <tr><td><strong>{{ $g['name'] }}</strong>@if (! $g['scored']) <span class="note">nur Anzeige</span>@endif</td><td>{{ $g['water'] === 'RHEIN' ? 'Rhein' : 'Donau' }}</td><td class="num">{{ $fmt($g['value']) }} cm</td><td class="num">{{ $g['glw'] ? $fmt($g['glw']).' cm' : '–' }}</td>
            <td>@if ($g['state_hw'] === 'high')<strong style="color:#C0261E">Hochwasser</strong>@else{{ $state[$g['state']] ?? '–' }}@endif</td><td>@if (! empty($g['forecast']))<span style="white-space:nowrap">{{ $fmt($g['forecast']['from']) }} → {{ $fmt($g['forecast']['to']) }} cm</span><br><span class="note">bis {{ \Illuminate\Support\Carbon::parse($g['forecast']['until'])->timezone('Europe/Vienna')->format('d.m. H:i') }}</span>@elseif ($g['water'] === 'RHEIN' && $g['scored'])<span class="note">Datenlücke</span>@else<span class="note">–</span>@endif</td><td>{{ $at($g['timestamp'] ?? null) }}</td></tr>
    @empty<tr><td colspan="7" class="note">Datenlücke – keine Pegeldaten abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: Wasserstraßen- und Schifffahrtsverwaltung des Bundes (PEGELONLINE); österreichische Donau-Pegel: via donau (ohne Einstufung, daher nur Anzeige). Die Vorhersage (Rhein, soweit die Verwaltung sie liefert) ist eine Anzeige und zählt nicht in die Lage. Der Rhein wird gegen den gleichwertigen Wasserstand bewertet (unter 100 % = Niedrigwasser), die Donau nach der Einstufung der Verwaltung.</p></div>

<h2 class="sec">Straße – Deutschland (Autobahn GmbH)</h2>
<div class="panel"><div class="en-scroll"><table class="en-table">
    <thead><tr><th>Autobahn</th><th class="num">Baustellen jetzt</th><th class="num">Streckensperrungen jetzt</th><th class="num">Verkehrsmeldungen jetzt</th></tr></thead>
    <tbody>@forelse (collect($roads)->sortBy('road', SORT_NATURAL)->all() as $r)
        <tr><td><strong>{{ $r['road'] }}</strong></td><td class="num">{{ $fmt($r['roadworks']) }}</td><td class="num">{{ $fmt($r['closures']) }}</td><td class="num">{{ $fmt($r['warnings']) }}</td></tr>
    @empty<tr><td colspan="4" class="note">Datenlücke – keine Verkehrsdaten abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: Die Autobahn GmbH des Bundes (offene Daten). Baustellen sind dauerhaft viele und zählen nicht in die Lage; bewertet werden Streckensperrungen und Verkehrsmeldungen.@if ($roads) Stand {{ $at(collect($roads)->max('fetched')) }}.@endif</p></div>

<h2 class="sec">Treibstoff, Kosten und Wetter</h2>
<div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.7">
    <li><strong>Diesel ({{ config("markets.markets.$market.name") }}):</strong> @if ($diesel){{ $fmt($diesel['value'], 0) }} €/1.000 l, {{ $pct($diesel['prev']) }} zur Vorwoche <span class="note">(EU Oil Bulletin, wöchentlich; zählt bei Straße und Binnenschiff)</span>@else<span class="note">Datenlücke – für diesen Markt liegt kein aktueller Dieselpreis vor.</span>@endif</li>
    <li><strong>Amtliche Wetterwarnung im Markt:</strong> @if ($alarm === null)<span class="note">Datenlücke – keine Warndaten für diesen Markt.</span>@else{{ [0 => 'keine Warnung', 1 => 'gelb', 2 => 'orange (schwer)', 3 => 'rot (extrem)'][$alarm] }} <span class="note">(MeteoAlarm)</span>@endif</li></ul></div>

<h2 class="sec">Luft – Flughafenwetter an Frachtdrehkreuzen</h2>
<div class="panel"><div class="en-scroll"><table class="en-table">
    <thead><tr><th>Flughafen</th><th>Flugkategorie</th><th class="num">Sicht (Meilen)</th><th class="num">Wind / Böen (kt)</th><th>Wetter</th><th>Meldung</th></tr></thead>
    <tbody>@forelse ($airports as $a)
        <tr><td><strong>{{ $a['name'] }}</strong> <span class="note">{{ $a['icao'] }}</span>@if (! empty($a['restricted'])) <span class="chip" style="background:#C9340018;color:#C93400">beschränkt</span>@endif</td><td>{{ $a['category'] }}</td><td class="num">{{ $a['visibility_mi'] ?? '–' }}</td><td class="num">{{ $a['wind_kt'] ?? '–' }}{{ $a['gust_kt'] ? ' / '.$a['gust_kt'] : '' }}</td><td>{{ $a['wx'] ?: '–' }}</td><td>{{ $at($a['observed'] ?? null) }}</td></tr>
    @empty<tr><td colspan="6" class="note">Datenlücke – keine Flughafenwetter-Meldungen abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: NOAA Aviation Weather Center (aktuelle Meldungen der Flughäfen, keine Vorhersage). VFR = gute Sicht, MVFR = eingeschränkt, IFR/LIFR = Instrumentenflugwetter (schlechte Sicht oder niedrige Wolken). <strong>Beschränkt</strong> = IFR/LIFR, Gewitter, Eisregen oder Böen ab {{ config('freshradar.sources.aviationweather.restricted.gust_kt') }} kt.</p></div>

<h2 class="sec">Schiene und weitere Lücken</h2>
<div class="panel"><p style="margin:0"><strong>Schiene – Datenlücke.</strong> {{ config('logisticsradar_methodik.modes.schiene.gap') }}.</p>
    <p style="margin:8px 0 0"><strong>Luft – weitere Datenlücke.</strong> {{ ucfirst(config('logisticsradar_methodik.modes.luft.gap')) }}; Frachtraten nur mit Lizenz.</p></div>

@include('partials.dwd-table')
@endsection
