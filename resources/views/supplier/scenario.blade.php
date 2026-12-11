@extends('layouts.app', ['title' => 'Lieferanten – Szenario'])
@php($imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'])
@section('content')
<h1 class="page">Ausfall-Szenario <span class="beta">Beta</span></h1>
<p class="sub">Was, wenn ein Land ausfällt? Wählen Sie ein Land – das Radar zeigt, welche Ihrer Lieferanten betroffen wären.</p>

<form method="get" class="panel formgrid" action="{{ route('supplier.scenario') }}">
    <label style="grid-column:1/-1">Angenommen, dieses Land fällt aus
        <select name="land" onchange="this.form.submit()"><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $name)<option value="{{ $iso }}" @selected($pick === $iso)>{{ $name }}</option>@endforeach</select></label>
    <noscript><div><button class="btn" type="submit">Anzeigen</button></div></noscript>
</form>

@if ($result)
    <h2 class="sec">Fällt aus: {{ $result['country']['name'] }}</h2>
    <div class="panel">
        <p style="margin:0">Aktuell: @include('partials.level-chip', ['level' => $result['country']['level']]) <span class="note">{{ $result['country']['headline'] }}</span></p>
    </div>

    <h2 class="sec">Ihre betroffenen Lieferanten</h2>
    <div class="panel">
    @forelse ($result['affected'] as $s)
        <div style="padding:10px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
            <strong>{{ $s['name'] }}</strong> <span class="note">· Wichtigkeit {{ $imp[$s['importance_key']] ?? '' }} · Ersatz {{ $s['replacement'] ? 'vorhanden' : 'nicht hinterlegt' }}@if ($s['what'] ?? $s['goods']) · {{ $s['what'] ?? $s['goods'] }}@endif</span>
        </div>
    @empty
        <p style="margin:0">Keiner Ihrer Lieferanten sitzt in diesem Land. <a href="{{ route('supplier.list') }}" style="color:var(--accent)">Lieferanten verwalten ›</a></p>
    @endforelse
    </div>

    <h2 class="sec">Ihre übrigen Lieferländer (aktuelle Lage)</h2>
    <div class="panel">
    @forelse ($result['others'] as $o)
        <div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}"><span>{{ $o['name'] }} <span class="note">· {{ implode(', ', $o['suppliers']) }}</span></span>@include('partials.level-chip', ['level' => $o['level']])</div>
    @empty
        <p style="margin:0">Sie haben keine Lieferanten in anderen Ländern eingetragen.</p>
    @endforelse
        <p class="note" style="margin:12px 0 0">Das ist keine Empfehlung: Ob ein Lieferant in einem anderen Land Menge, Qualität und Preis liefern kann, bewertet das Radar nicht. „Unklar“ heißt: zu wenig Daten, keine Entwarnung.</p>
    </div>

    <h2 class="sec">Was jetzt zu prüfen wäre</h2>
    <div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.7">@foreach ($texts as $t)<li>{{ $t }}</li>@endforeach</ul></div>
@endif
@endsection
