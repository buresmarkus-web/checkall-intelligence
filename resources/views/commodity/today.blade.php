@extends('layouts.app', ['title' => 'Rohstoffe – Heute'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $ym = fn ($p) => $p ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $p)->locale('de')->translatedFormat('F Y') : null;
    $latest = collect($items)->where('gap', false)->max('period');
@endphp
@section('content')
<h1 class="page">{{ __('Heute · Rohstoffe') }}</h1>
<p class="sub">Preise und Veränderungen der wichtigsten Rohstoffe auf einen Blick. Jede Zahl mit Stand; wo es keine Daten gibt, steht „Datenlücke“.</p>
@include('partials.legend')
<p class="note">Es sind <strong>{{ __('Monatswerte') }}</strong> mit etwa einem Monat Verzug{{ $latest ? ' (aktuell: '.$ym($latest).')' : '' }} – kein Tageshandel. Lage nach Methodik {{ $lage['version'] }} · <a href="{{ route('commodity.explain') }}" style="color:var(--accent)">{{ __('So wird bewertet') }}</a>.</p>
@include('commodity.partials.toolbar')

<div class="en-tiles">
    @foreach ($indices as $x)
        @if ($x['value'] !== null)
            <div class="en-tile"><span class="k">{{ $x['label'] }} (Index)</span><span class="v">{{ $fmt($x['value']) }}</span>
                <span class="d">@include('commodity.partials.chg', ['pct' => $x['m1']]) <span class="note">{{ __('zum Vormonat') }}</span></span></div>
        @else
            <div class="en-tile gap"><span class="k">{{ $x['label'] }} (Index)</span><span class="v">{{ __('Datenlücke') }}</span></div>
        @endif
    @endforeach
    <div class="en-tile gap"><span class="k">{{ __('Stahl') }}</span><span class="v">{{ __('Datenlücke') }}</span><span class="d note">{{ __('keine freie Tagesquelle') }}</span></div>
</div>
<p class="note">{{ __('Indizes der Weltbank (2010 = 100, in US-Dollar).') }}</p>

@include('commodity.partials.mine', ['mine' => $mine])

<h2 class="sec">{{ __('Was ist neu seit gestern?') }}</h2>
@php
    $kind = ['worse' => ['Schlechter', '#C0261E'], 'urgency' => ['Handlung geändert', '#C93400'], 'data' => ['Datenlage geändert', '#6E6E73'], 'better' => ['Besser', '#248A3D']];
@endphp
<div class="panel">
    @if (! $trend['ref'])
        <span class="note">Noch kein Vergleichsstand. Die Änderungen erscheinen, sobald es eine Bewertung gibt, die mindestens 20 Stunden zurückliegt.</span>
    @elseif ($trend['changes'] === [])
        Kein Rohstoff hat Stufe oder Handlung gewechselt <span class="note">(verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }})</span>.
    @else
        <ul style="margin:0;padding-left:20px">@foreach ($trend['changes'] as $c)<li><a href="{{ route('commodity.show', $c['key']) }}" style="color:inherit"><strong>{{ $c['name'] }}</strong></a> <span class="chip" style="background:{{ $kind[$c['kind']][1] }}18;color:{{ $kind[$c['kind']][1] }}">{{ $kind[$c['kind']][0] }}</span> {{ $c['text'] }}</li>@endforeach</ul>
        <p class="note" style="margin-bottom:0">Verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
    @endif
</div>

@if ($lage['opportunities'])
<h2 class="sec">{{ __('Einkaufschancen') }}</h2>
<div class="panel"><ul style="margin:0;padding-left:20px">@foreach (array_slice($lage['opportunities'], 0, 8) as $o)<li><a href="{{ route('commodity.show', $o['key']) }}" style="color:inherit"><strong>{{ $o['name'] }}:</strong></a> {{ $o['text'] }}</li>@endforeach</ul>
    @if (count($lage['opportunities']) > 8)<p class="note" style="margin:8px 0 0">… und {{ count($lage['opportunities']) - 8 }} weitere.</p>@endif
    <p class="note" style="margin-bottom:0">Fallende Preise senken die Lage nicht, sie sind eine Gelegenheit zum Einkauf.</p></div>
@endif

<h2 class="sec">{{ __('Größte Bewegungen zum Vormonat') }}</h2>
<div class="en-two">
    @foreach ([['up', 'Stärkste Anstiege'], ['down', 'Stärkste Rückgänge']] as [$k, $title])
    <div class="panel"><strong>{{ $title }}</strong>
        @forelse ($movers[$k] as $i)
            <a class="en-mv" href="{{ route('commodity.show', $i['key']) }}"><span>{{ $i['name'] }}</span><span>@include('commodity.partials.chg', ['pct' => $i['m1']])</span></a>
        @empty
            <p class="note" style="margin:8px 0 0">{{ __('Keine Veränderung in diese Richtung.') }}</p>
        @endforelse
    </div>
    @endforeach
</div>

<h2 class="sec">{{ __('Lage je Gruppe') }}</h2>
<p class="note" style="margin-top:-6px">Export für {{ $profile['name'] }}: <a href="{{ route('commodity.export', array_filter(['format' => 'pdf', 'w' => $usd ? 'usd' : null])) }}" style="color:var(--accent)">PDF</a> · <a href="{{ route('commodity.export', array_filter(['format' => 'csv', 'w' => $usd ? 'usd' : null])) }}" style="color:var(--accent)">{{ __('CSV (Excel)') }}</a></p>
<div class="en-cards">
@foreach ($groups as $gk => $gname)
    @php($gi = collect($items)->where('group', $gk))
    @php($ok = $gi->where('gap', false))
    @php($g = $lage['groups'][$gk])
    @php($gc = \App\Modules\FreshRadar\Risk\Labels::LEVEL_COLOR[$g['level']] ?? '#6E6E73')
    <a class="en-card" href="{{ route('commodity.list', ['gruppe' => $gk]) }}" style="display:block;color:inherit;border-left:6px solid {{ $gc }}">
        <span class="tag">{{ $ok->count() }} von {{ $gi->count() }} mit Wert</span><h3>{{ $gname }}</h3>
        <div>@include('partials.level-chip', ['level' => $g['level']])</div>
        @php($down = $ok->filter(fn ($x) => ($x['m1'] ?? 0) < -0.4)->count())
        @php($up = $ok->filter(fn ($x) => ($x['m1'] ?? 0) > 0.4)->count())
        <p style="color:var(--text)">{{ $up }} steigen, {{ $down }} fallen zum Vormonat.@if ($g['noteworthy']) Auffällig: {{ implode(', ', array_slice($g['noteworthy'], 0, 3)) }}.@endif</p>
        <p>{{ __('Alle ansehen ›') }}</p>
    </a>
@endforeach
</div>

<h2 class="sec">{{ __('Preise im Überblick') }}</h2>
@include('commodity.partials.table', ['lage' => $lage, 'items' => collect($items)->whereIn('key', ['kupfer', 'aluminium', 'gold', 'silber', 'weizen', 'mais', 'sojabohnen', 'zucker', 'kaffee', 'kakao', 'harnstoff', 'schnittholz'])->all()])
<p class="note"><a href="{{ route('commodity.list') }}" style="color:var(--accent)">Alle {{ count($items) }} Rohstoffe ansehen ›</a> · Energie (Öl, Gas, Kohle, Strom) finden Sie im EnergyRadar.</p>
@endsection
