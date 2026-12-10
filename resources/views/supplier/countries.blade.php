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
@endif

<h2 class="sec">Länder meiner Lieferanten</h2>
@if ($rows === [])
    <div class="panel">Noch keine Lieferanten eingetragen. <a href="{{ route('supplier.list') }}#neu" style="color:var(--accent)">Lieferanten eintragen ›</a></div>
@else
    <div class="en-cards">@foreach ($rows as $r)
        <div>@include('energy.partials.lage-card', ['r' => $r, 'noVuln' => true])<p class="note" style="margin:6px 6px 0">Lieferanten: {{ implode(', ', $r['suppliers']) }}</p></div>
    @endforeach</div>
@endif
@endsection
