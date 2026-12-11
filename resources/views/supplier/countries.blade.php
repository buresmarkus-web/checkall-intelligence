@extends('layouts.app', ['title' => 'Lieferanten – Länder'])
@section('content')
<h1 class="page">Länder <span class="beta">Beta</span></h1>
<p class="sub">Die Lage in den Ländern Ihrer Lieferanten – mit den Messwerten, ihrer Quelle und ihrem Stand. Dazu können Sie jedes Land nachschlagen.</p>

<form method="get" class="panel formgrid" action="{{ route('supplier.countries') }}">
    <label style="grid-column:1/-1">Land nachschlagen
        <select name="land" onchange="this.form.submit()"><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $name)<option value="{{ $iso }}" @selected($pick === $iso)>{{ $name }}</option>@endforeach</select></label>
    <noscript><div><button class="btn" type="submit">Anzeigen</button></div></noscript>
</form>

@if ($detail)
    <h2 class="sec">{{ $detail['name'] }}</h2>
    <div class="en-cards">@include('energy.partials.lage-card', ['r' => ['name' => $detail['name']] + $detail, 'noVuln' => true])</div>
    <p class="note" style="margin:8px 6px 0">Logistikleistung (nur zur Information, zählt nicht in die Lage):
        @if ($lpi)
            {{ number_format($lpi['value'], 1, ',', '.') }} von 5 – Logistics Performance Index der Weltbank, Stand {{ $lpi['year'] }}
        @else
            <strong>Datenlücke</strong> – kein Wert der Weltbank für dieses Land
        @endif
    </p>
@endif

<h2 class="sec">Länder meiner Lieferanten</h2>
@if ($rows === [])
    <div class="panel">Noch keine Lieferanten eingetragen. <a href="{{ route('supplier.list') }}#neu" style="color:var(--accent)">Lieferanten eintragen ›</a></div>
@else
    <div class="en-cards">@foreach ($rows as $r)
        <div>@include('energy.partials.lage-card', ['r' => $r, 'noVuln' => true])<p class="note" style="margin:6px 6px 0">Lieferanten: {{ implode(', ', $r['suppliers']) }}</p>@include('supplier.partials.news', ['news' => $news[$r['iso']] ?? null, 'countryName' => $r['name']])</div>
    @endforeach</div>
@endif

<h2 class="sec">{{ __('Weltlage: Länder mit Auffälligkeiten') }}</h2>
<div class="panel">
@forelse ($world as $w)
    <a href="{{ route('supplier.countries', ['land' => $w['iso']]) }}" style="display:block;padding:9px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
        <span style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><strong>{{ $w['name'] }}</strong> @include('partials.level-chip', ['level' => $w['level']]) <span class="note">{{ $w['headline'] }}</span></span></a>
@empty
    <p style="margin:0">Unter den {{ count($countries) }} Ländern der Auswahl ist aktuell keines mit Auffälligkeit in den verfügbaren Daten.</p>
@endforelse
    <p class="note" style="margin:12px 0 0">Das ist die Lage der Länder – unabhängig von Ihren Lieferanten.@if ($worldUnclear > 0) Bei {{ $worldUnclear }} Ländern reichen die Daten für eine Bewertung nicht aus („Unklar“, keine Entwarnung).@endif</p>
</div>
@endsection
