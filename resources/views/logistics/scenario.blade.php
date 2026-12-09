@extends('layouts.app', ['title' => 'Logistik – Szenario'])
@php
    $stLabel = ['ok' => 'wie üblich', 'watch' => 'beobachten', 'high' => 'erhöht', 'crit' => 'kritisch', 'gap' => 'Datenlücke'];
    $typeLabel = ['strasse' => 'Autobahnen', 'see' => 'Häfen und Engstellen', 'binnen' => 'Pegel', 'luft' => 'Flughäfen'];
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
@endphp
@section('content')
<h1 class="page">Ausfall-Szenario <span class="beta">Beta</span></h1>
<p class="sub">Was, wenn ein Knoten ausfällt? Wählen Sie einen Hafen, eine Autobahn, einen Pegel oder einen Flughafen – das Radar zeigt, welche Ihrer Strecken betroffen wären und welche gleichartigen Knoten es gibt.</p>

<form method="get" class="panel formgrid" action="{{ route('logistics.scenario') }}">
    <label style="grid-column:1/-1">Angenommen, dieser Knoten fällt aus
        <select name="knoten" onchange="this.form.submit()">
            <option value="">– bitte wählen –</option>
            @foreach ($catalog as $mode => $items)@continue($items === [])
                <optgroup label="{{ $typeLabel[$mode] ?? $mode }}">@foreach ($items as $k => $name)<option value="{{ $k }}" @selected($key === $k)>{{ $name }}</option>@endforeach</optgroup>
            @endforeach
        </select></label>
    <noscript><div><button class="btn" type="submit">Anzeigen</button></div></noscript>
</form>

@if ($result)
    @php($n = $result['node'])
    <h2 class="sec">Fällt aus: {{ $n['name'] }}</h2>
    <div class="panel">
        <p style="margin:0">@include('logistics.partials.mode-icon', ['mode' => $result['mode']])Aktuell: <strong style="color:{{ $colors[$n['status']] }}">{{ $stLabel[$n['status']] }}</strong> <span class="note">· {{ $n['text'] }}</span></p>
    </div>

    <h2 class="sec">Ihre betroffenen Strecken</h2>
    <div class="panel">
    @forelse ($result['affected'] as $a)
        <div style="padding:10px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
            <strong>{{ $a['name'] }}</strong> <span class="note">· Wichtigkeit {{ $imp[$a['importance']] ?? '' }}</span>
            <div class="note">@if ($a['others'])Weitere Knoten auf dieser Strecke: {{ collect($a['others'])->map(fn ($o) => $o['name'].' ('.$stLabel[$o['status']].')')->implode(', ') }}@else Keine weiteren Knoten hinterlegt – die Strecke hängt allein an diesem Knoten.@endif</div>
        </div>
    @empty
        <p style="margin:0">Keine Ihrer Strecken führt über diesen Knoten. <a href="{{ route('logistics.routes') }}" style="color:var(--accent)">Strecken verwalten ›</a></p>
    @endforelse
    </div>

    <h2 class="sec">Gleichartige Knoten (aktueller Status)</h2>
    <div class="panel">
    @forelse ($result['alternatives'] as $alt)
        <div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}"><span>{{ $alt['name'] }}</span><span style="color:{{ $colors[$alt['status']] }};white-space:nowrap">{{ $stLabel[$alt['status']] }}</span></div>
    @empty
        <p style="margin:0">Keine gleichartigen Knoten im Radar.</p>
    @endforelse
        <p class="note" style="margin:12px 0 0">Das ist keine Empfehlung: Ob ein anderer Knoten Menge, Entfernung und Kosten bewältigt, bewertet das Radar nicht. Knoten ohne Daten sind Datenlücken, nicht „frei“.</p>
    </div>

    <h2 class="sec">Was jetzt zu prüfen wäre</h2>
    <div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.7">@foreach ($texts as $t)<li>{{ $t }}</li>@endforeach</ul></div>
@endif
@endsection
