@extends('layouts.app', ['title' => 'Logistik – Meine Routen'])
@php
    $typeLabel = ['strasse' => 'Autobahnen', 'see' => 'Häfen und Engstellen', 'binnen' => 'Pegel', 'luft' => 'Flughäfen', 'schiene' => 'Stationen'];
@endphp
@section('content')
<h1 class="page">Meine Routen</h1>
<p class="sub">Legen Sie Ihre Strecken an – ohne Schnittstelle zu Ihrem System. Das Radar zeigt für jede Strecke die Lage und was zu tun ist.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

@include('partials.data-quality', ['findings' => $findings])

<h2 class="sec">Meine Strecken</h2>
<div class="panel">
@if ($routes === [])
    <p style="margin:0">Noch keine Strecke. Legen Sie unten Ihre erste an, zum Beispiel „Hamburg → Wien“ per Lkw über die Autobahnen A7 und A9. <a href="#neu" style="color:var(--accent)">Strecke anlegen ›</a></p>
@else
    @include('logistics.partials.routes-table', ['routes' => $routes, 'routeSeries' => $routeSeries, 'manage' => true])
    <p class="note" style="margin:10px 0 0">Die Lage einer Strecke ist die schlechteste Stufe aus der Lage des Verkehrsträgers und dem Status der gewählten Stationen. Stationen ohne aktuelle Daten werden als Datenlücke genannt – nie als „in Ordnung“. Die Handlung ergibt sich aus Lage × Wichtigkeit. „Alarm ab“: Sie bekommen eine E-Mail, sobald die Lage der Strecke diese Stufe erreicht.</p>
@endif
</div>

<details class="fold" id="import" @if ($routes === [] || $errors->has('datei') || request()->has('zu_gross')) open @endif><summary>Viele Routen auf einmal (Excel)</summary><div class="fold-body"><div class="panel">
    <p style="margin:0 0 10px">Haben Sie Ihre Strecken schon in einer Liste? Laden Sie unsere Vorlage herunter, füllen Sie sie aus und laden Sie sie wieder hoch. Sie sehen vorher eine Vorschau, und wir sagen Ihnen genau, welche Zeile ein Problem hat.</p>
    <p style="margin:0 0 12px"><a class="btn" href="{{ route('logistics.routes.template', 'xlsx') }}">Excel-Vorlage herunterladen</a> <a href="{{ route('logistics.routes.template', 'csv') }}" class="note" style="margin-left:10px;color:var(--accent)">oder als CSV</a></p>
    <form method="post" action="{{ route('logistics.routes.import.upload') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        @csrf
        @include('partials.file-pick')
        <button class="btn" type="submit">Datei prüfen</button>
    </form>
    @if ($errors->has('datei') || request()->has('zu_gross'))<div class="err" style="margin-top:10px">{{ $errors->first('datei') ?: 'Die Datei ist zu groß (höchstens 2 MB).' }}</div>@endif
    <p class="note" style="margin:10px 0 0">Excel (.xlsx) oder CSV, bis 2 MB und {{ config('logistics.import.max_rows') }} Strecken je Datei. Ihre Datei wird nicht gespeichert; nur Sie sehen, was Sie importieren.</p>
</div></div></details>

<details class="fold" id="neu" @if ($routes === [] || ($errors->any() && ! $errors->has('datei')) || old('from_country')) open @endif><summary>Neue Strecke</summary><div class="fold-body">
<form method="post" action="{{ route('logistics.routes.store') }}" class="panel formgrid">
    @csrf
    <label>Von – Land<select name="from_country" required><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $n)<option value="{{ $iso }}" @selected(old('from_country') === $iso)>{{ $n }}</option>@endforeach</select></label>
    <label>Von – Ort (optional)<input name="from_place" maxlength="80" value="{{ old('from_place') }}" placeholder="z. B. Hamburg"></label>
    <label>Nach – Land<select name="to_country" required><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $n)<option value="{{ $iso }}" @selected(old('to_country') === $iso)>{{ $n }}</option>@endforeach</select></label>
    <label>Nach – Ort (optional)<input name="to_place" maxlength="80" value="{{ old('to_place') }}" placeholder="z. B. Wien"></label>
    <label>Name der Strecke (optional)<input name="name" maxlength="80" value="{{ old('name') }}" placeholder="leer = aus Von und Nach"></label>
    <label>Verkehrsträger
        <select name="mode" id="mode" required>@foreach ($modes as $k => $m)<option value="{{ $k }}" @selected(old('mode', 'strasse') === $k)>{{ $m['name'] }}</option>@endforeach</select></label>
    <label>Wichtigkeit für Ihr Unternehmen
        <select name="importance"><option value="high">Hoch</option><option value="mid" selected>Mittel</option><option value="low">Niedrig</option></select></label>
    <div style="grid-column:1/-1"><strong>Stationen auf der Strecke</strong> <span class="note">(optional – wählen Sie, was Ihre Strecke berührt; ohne Auswahl zählt nur der Verkehrsträger)</span></div>
    @foreach ($catalog as $mode => $items)
        <fieldset class="nodeset" data-mode="{{ $mode }}" style="grid-column:1/-1;border:1px solid var(--line2);border-radius:16px;padding:10px 14px;margin:0">
            <legend class="note" style="padding:0 6px">@include('logistics.partials.mode-icon', ['mode' => $mode, 'size' => 16]){{ $modes[$mode]['name'] }}: {{ $typeLabel[$mode] }}</legend>
            @forelse ($items as $key => $label)
                <label style="display:inline-flex;gap:6px;align-items:center;margin:4px 14px 4px 0;font-size:14px"><input type="checkbox" name="nodes[]" value="{{ $key }}" style="width:auto"> {{ $label }}</label>
            @empty
                <span class="note">Für die Schiene gibt es noch keine Stationen (Datenlücke).</span>
            @endforelse
        </fieldset>
    @endforeach
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Strecke speichern</button></div>
</form>
<script>
(function(){var m=document.getElementById('mode');function s(){document.querySelectorAll('.nodeset').forEach(function(f){var on=f.dataset.mode===m.value;f.style.display=on?'':'none';f.querySelectorAll('input').forEach(function(i){i.disabled=!on;if(!on)i.checked=false})})}m.onchange=s;s()})();
</script>
</div></details>
@endsection
