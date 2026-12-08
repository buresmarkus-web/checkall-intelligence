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
    <thead><tr><th>Pegel</th><th>Gewässer</th><th class="num">Wasserstand</th><th class="num">gleichwertiger Wasserstand (GlW)</th><th>Einstufung der Verwaltung</th><th>Stand</th></tr></thead>
    <tbody>@forelse ($gauges as $g)
        <tr><td><strong>{{ $g['name'] }}</strong>@if (! $g['scored']) <span class="note">nur Anzeige</span>@endif</td><td>{{ $g['water'] === 'RHEIN' ? 'Rhein' : 'Donau' }}</td><td class="num">{{ $fmt($g['value']) }} cm</td><td class="num">{{ $g['glw'] ? $fmt($g['glw']).' cm' : '–' }}</td>
            <td>@if ($g['state_hw'] === 'high')<strong style="color:#C0261E">Hochwasser</strong>@else{{ $state[$g['state']] ?? '–' }}@endif</td><td>{{ $at($g['timestamp'] ?? null) }}</td></tr>
    @empty<tr><td colspan="6" class="note">Datenlücke – keine Pegeldaten abgerufen.</td></tr>@endforelse</tbody></table></div>
    <p class="note" style="margin:8px 0 0">Quelle: Wasserstraßen- und Schifffahrtsverwaltung des Bundes (PEGELONLINE); österreichische Donau-Pegel: via donau (ohne Einstufung, daher nur Anzeige). Der Rhein wird gegen den gleichwertigen Wasserstand bewertet (unter 100 % = Niedrigwasser), die Donau nach der Einstufung der Verwaltung.</p></div>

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

<h2 class="sec">Schiene und Luft</h2>
<div class="panel"><p style="margin:0"><strong>Datenlücke.</strong> {{ config('logisticsradar_methodik.modes.schiene.gap') }}. Luft: {{ config('logisticsradar_methodik.modes.luft.gap') }}.</p></div>
@endsection
