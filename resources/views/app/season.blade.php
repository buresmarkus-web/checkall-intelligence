@extends('layouts.app', ['title' => 'Saison'])
@php $names = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D']; @endphp
@section('content')
<h1 class="page">Saison</h1>
<p class="sub">Wann ist welche Sorte heimisch verfügbar? Für Einkaufsplanung und Umstellung der Herkunft.</p>

<div class="seg">
    @foreach ([null => 'Alle', 'obst' => 'Obst', 'gemuese' => 'Gemüse'] as $k => $l)<a href="{{ route('app.season', array_filter(['kategorie' => $k])) }}" @class(['on' => ($cat ?: null) === $k])>{{ $l }}</a>@endforeach
</div>

<div class="panel seasonbox">
    <div class="srow shead"><span></span>@foreach ($names as $i => $m)<span @class(['nowm' => $i + 1 === $month])>{{ $m }}</span>@endforeach</div>
    @foreach ($groups as $family => $items)
        <div class="sfam">{{ $family ?: 'Sonstige' }}</div>
        @foreach ($items as $p)
            @php($sm = $p->seasonMonths())
            <a class="srow" href="{{ route('app.product', ['key' => $p->key, 'rolle' => 'einkauf']) }}">
                <span class="sname">{{ trim(($p->icon ?? '').' '.$p->name_de) }}@if (empty($sm))<small>reine Importware</small>@endif</span>
                @foreach (range(1, 12) as $mo)<i @class(['on' => in_array($mo, $sm), 'nowm' => $mo === $month])></i>@endforeach
            </a>
        @endforeach
    @endforeach
    <p class="note" style="margin:14px 0 0"><span class="lg on"></span> heimische Saison in {{ \App\Support\Market::profile()['name'] }} (Stammdaten, redaktionell{{ \App\Support\Market::current() !== 'AT' ? '; vorerst wie in Österreich angenommen' : '' }}) · Rahmen = aktueller Monat · Ohne Markierung: keine heimische Saison, die Ware kommt aus dem Import. Die Aufstellung ist eine Planungshilfe, keine Ernteprognose.</p>
</div>
@endsection
