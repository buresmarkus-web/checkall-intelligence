@extends('layouts.app', ['title' => 'Lieferanten – Meine Lieferanten'])
@section('content')
<h1 class="page">Meine Lieferanten</h1>
<p class="sub">Tragen Sie Ihre Lieferanten ein – ohne Schnittstelle zu Ihrem System. Das Radar zeigt für jeden die Lage an seinem Standort und was zu tun ist.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

@include('partials.data-quality', ['findings' => $findings])

<h2 class="sec">Meine Lieferanten</h2>
<div class="panel">
@if ($rows === [])
    <p style="margin:0">Noch kein Lieferant eingetragen. <a href="#neu" style="color:var(--accent)">Lieferanten eintragen ›</a></p>
@else
    @include('supplier.partials.table', ['rows' => $rows, 'series' => $series, 'manage' => true, 'alerts' => $alerts, 'docs' => $docs])
    <p class="note" style="margin:10px 0 0">Mit „Öffnen“ sehen Sie die Gründe, ändern Angaben (Wichtigkeit, Ersatz, Lager, Alarm) und tragen Nachweise ein.</p>
@endif
</div>

<details class="fold" id="import" @if ($rows === [] || $errors->has('datei') || request()->has('zu_gross')) open @endif><summary>Viele Lieferanten auf einmal (Excel)</summary><div class="fold-body"><div class="panel">
    <p style="margin:0 0 10px">Haben Sie Ihre Lieferanten schon in einer Liste? Laden Sie unsere Vorlage herunter, füllen Sie sie aus und laden Sie sie wieder hoch. Sie sehen vorher eine Vorschau, und wir sagen Ihnen genau, welche Zeile ein Problem hat.</p>
    <p style="margin:0 0 12px"><a class="btn" href="{{ route('supplier.template', 'xlsx') }}">Excel-Vorlage herunterladen</a> <a href="{{ route('supplier.template', 'csv') }}" class="note" style="margin-left:10px;color:var(--accent)">oder als CSV</a></p>
    <form method="post" action="{{ route('supplier.import.upload') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        @csrf
        @include('partials.file-pick')
        <button class="btn" type="submit">Datei prüfen</button>
    </form>
    @if ($errors->has('datei') || request()->has('zu_gross'))<div class="err" style="margin-top:10px">{{ $errors->first('datei') ?: 'Die Datei ist zu groß (höchstens 2 MB).' }}</div>@endif
    <p class="note" style="margin:10px 0 0">Excel (.xlsx) oder CSV, bis 2 MB und {{ config('supplier.import.max_rows') }} Lieferanten je Datei. Ihre Datei wird nicht gespeichert; nur Sie sehen, was Sie importieren.</p>
</div></div></details>

<details class="fold" id="neu" @if ($rows === [] || ($errors->any() && ! $errors->has('datei')) || old('name')) open @endif><summary>Neuer Lieferant</summary><div class="fold-body">
<form method="post" action="{{ route('supplier.store') }}" class="panel formgrid">
    @csrf
    <label>Name<input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="z. B. Metallwerk Beispiel GmbH"></label>
    <label>Land<select name="country" required><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $name)<option value="{{ $iso }}" @selected(old('country') === $iso)>{{ $name }}</option>@endforeach</select></label>
    <label>Ort oder Region (optional)<input name="place" maxlength="80" value="{{ old('place') }}" placeholder="z. B. Mailand"></label>
    <label>Warengruppe (optional)<select name="category"><option value="">– bitte wählen –</option>@foreach ($categories as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label>Produkt (optional)<input name="goods" maxlength="120" value="{{ old('goods') }}" placeholder="z. B. Stahlteile"></label>
    <label>Wichtigkeit für Ihr Unternehmen<select name="importance"><option value="high">Hoch</option><option value="mid" selected>Mittel</option><option value="low">Niedrig</option></select></label>
    <label style="display:flex;gap:8px;align-items:center;margin-top:24px"><input type="checkbox" name="replacement" value="1" style="width:auto"> Ersatzlieferant vorhanden</label>
    <label>Einkaufsanteil in % (optional)<input type="number" name="share_pct" min="0" max="100" step="1" value="{{ old('share_pct') }}" placeholder="z. B. 25"></label>
    <label>Lagerreichweite in Tagen (optional)<input type="number" name="stock_days" min="0" max="3650" step="1" value="{{ old('stock_days') }}" placeholder="z. B. 30"></label>
    <label>Jahreseinkauf in Euro (optional)<input type="number" name="annual_spend" min="0" step="1" value="{{ old('annual_spend') }}" placeholder="z. B. 250000"></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Lieferant speichern</button></div>
</form>
</div></details>
@endsection
