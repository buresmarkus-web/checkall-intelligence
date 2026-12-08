@extends('layouts.app', ['title' => 'Rohstoffe – Heute'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $ym = fn ($p) => $p ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $p)->locale('de')->translatedFormat('F Y') : null;
    $latest = collect($items)->where('gap', false)->max('period');
@endphp
@section('content')
<h1 class="page">Heute · Rohstoffe</h1>
<p class="sub">Preise und Veränderungen der wichtigsten Rohstoffe auf einen Blick. Jede Zahl mit Stand; wo es keine Daten gibt, steht „Datenlücke“.</p>
<p class="note">Kennzahlen aus Messwerten. Es sind <strong>Monatswerte</strong> mit etwa einem Monat Verzug{{ $latest ? ' (aktuell: '.$ym($latest).')' : '' }} – kein Tageshandel. Eine Lagebewertung mit Handlungsempfehlung folgt in der nächsten Ausbaustufe.</p>
@include('commodity.partials.toolbar')

<div class="en-tiles">
    @foreach ($indices as $x)
        @if ($x['value'] !== null)
            <div class="en-tile"><span class="k">{{ $x['label'] }} (Index)</span><span class="v">{{ $fmt($x['value']) }}</span>
                <span class="d">@include('commodity.partials.chg', ['pct' => $x['m1']]) <span class="note">zum Vormonat</span></span></div>
        @else
            <div class="en-tile gap"><span class="k">{{ $x['label'] }} (Index)</span><span class="v">Datenlücke</span></div>
        @endif
    @endforeach
    <div class="en-tile gap"><span class="k">Stahl</span><span class="v">Datenlücke</span><span class="d note">keine freie Tagesquelle</span></div>
</div>
<p class="note">Indizes der Weltbank (2010 = 100, in US-Dollar).</p>

<h2 class="sec">Größte Bewegungen zum Vormonat</h2>
<div class="en-two">
    @foreach ([['up', 'Stärkste Anstiege'], ['down', 'Stärkste Rückgänge']] as [$k, $title])
    <div class="panel"><strong>{{ $title }}</strong>
        @forelse ($movers[$k] as $i)
            <a class="en-mv" href="{{ route('commodity.show', $i['key']) }}"><span>{{ $i['name'] }}</span><span>@include('commodity.partials.chg', ['pct' => $i['m1']])</span></a>
        @empty
            <p class="note" style="margin:8px 0 0">Keine Veränderung in diese Richtung.</p>
        @endforelse
    </div>
    @endforeach
</div>

<h2 class="sec">Die Gruppen</h2>
<div class="en-cards">
@foreach ($groups as $gk => $gname)
    @php($gi = collect($items)->where('group', $gk))
    @php($ok = $gi->where('gap', false))
    <a class="en-card" href="{{ route('commodity.list', ['gruppe' => $gk]) }}" style="display:block;color:inherit">
        <span class="tag">{{ $ok->count() }} von {{ $gi->count() }} mit Wert</span><h3>{{ $gname }}</h3>
        @php($down = $ok->filter(fn ($x) => ($x['m1'] ?? 0) < -0.4)->count())
        @php($up = $ok->filter(fn ($x) => ($x['m1'] ?? 0) > 0.4)->count())
        <p style="color:var(--text)">{{ $up }} steigen, {{ $down }} fallen zum Vormonat.</p>
        <p>Alle ansehen ›</p>
    </a>
@endforeach
</div>

<h2 class="sec">Preise im Überblick</h2>
@include('commodity.partials.table', ['items' => collect($items)->whereIn('key', ['kupfer', 'aluminium', 'gold', 'silber', 'weizen', 'mais', 'sojabohnen', 'zucker', 'kaffee', 'kakao', 'harnstoff', 'schnittholz'])->all()])
<p class="note"><a href="{{ route('commodity.list') }}" style="color:var(--accent)">Alle {{ count($items) }} Rohstoffe ansehen ›</a> · Energie (Öl, Gas, Kohle, Strom) finden Sie im EnergyRadar.</p>
@endsection
