@extends('layouts.app', ['title' => $item['name'].' – Rohstoffe'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $ymLabel = fn ($p) => \Illuminate\Support\Carbon::createFromFormat('Y-m', $p)->locale('de')->translatedFormat('F Y');
    $series = $item['gap'] ? [] : array_slice($item['series'], -$years * 12, null, true);
@endphp
@section('content')
<p class="note" style="margin:8px 0 14px"><a href="{{ route('commodity.list', ['gruppe' => $item['group']]) }}" style="color:var(--accent)">‹ {{ $groups[$item['group']] }}</a></p>
<h1 class="page">{{ $item['name'] }}</h1>
@include('commodity.partials.toolbar')

@if ($item['gap'])
    <div class="panel"><strong>Datenlücke</strong> – {{ $item['reason'] }}. Wir zeigen keinen geschätzten Wert.</div>
@else
<div class="panel">
    <div style="display:flex;gap:34px;flex-wrap:wrap;margin-bottom:10px">
        <div><span class="note">Monatsdurchschnitt {{ $ymLabel($item['period']) }}</span><br><span style="font-size:36px;letter-spacing:-.03em">@include('commodity.partials.price', ['i' => $item])</span></div>
        <div><span class="note">zum Vormonat</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['m1']])</span></div>
        <div><span class="note">zu 3 Monaten</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['m3']])</span></div>
        <div><span class="note">zum Vorjahr</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['y1']])</span></div>
    </div>
    <div class="seg" style="margin:6px 0 10px">@foreach ([1, 3, 5, 10] as $j)<a href="{{ request()->fullUrlWithQuery(['j' => $j]) }}" @class(['on' => $years === $j])>{{ $j }} {{ $j === 1 ? 'Jahr' : 'Jahre' }}</a>@endforeach</div>
    @include('commodity.partials.line-chart', ['series' => $series, 'currency' => $item['currency'], 'per' => $item['per']])
    <p class="note" style="margin:8px 0 0">Monatsdurchschnitte{{ $item['currency'] !== $item['asked'] ? ' – der Wechselkurs für den letzten Monat liegt nicht vor, deshalb in US-Dollar' : '' }}. Eine Lagebewertung mit Handlungsempfehlung folgt in der nächsten Ausbaustufe.@if ($isAdmin) · Quelle: Weltbank Pink Sheet; abgerufen {{ $fetched?->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>
</div>
@endif
@endsection
