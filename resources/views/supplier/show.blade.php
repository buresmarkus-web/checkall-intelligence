@extends('layouts.app', ['title' => $supplier->name.' – Lieferant'])
@section('content')
@php
    use App\Modules\FreshRadar\Risk\Labels;
    use App\Modules\SupplierRadar\Services\SupplierDocs;
@endphp
<p class="note" style="margin:0 0 6px"><a href="{{ route('supplier.list') }}" style="color:var(--accent)">‹ Meine Lieferanten</a></p>
<h1 class="page">{{ $supplier->name }}</h1>
<p class="sub">{{ $row['country_name'] ?? '' }}@if ($supplier->place) · {{ $supplier->place }}@endif @if ($row && $row['what']) · {{ $row['what'] }}@endif</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

<h2 class="sec">Auf einen Blick</h2>
<div class="panel">
    <div class="en-scroll"><table class="en-table"><tbody>
        <tr><th>Lage am Standort</th><td>@if ($row)@include('partials.level-chip', ['level' => $row['level']]) <span class="note">· {{ Labels::URGENCY[$row['urgency']] }}</span><br><span class="note">@if ($row['level'] === 'unclear')Datenlücke: zu wenig Daten für eine Bewertung – das ist keine Entwarnung.@elseif ($row['reasons']){{ implode(' · ', array_slice($row['reasons'], 0, 3)) }}@else Keine Auffälligkeit.@endif</span>@endif</td></tr>
        <tr><th>Jahreseinkauf</th><td>@if ($supplier->annual_spend !== null){{ \App\Modules\SupplierRadar\Services\SupplierExposure::eur($supplier->annual_spend) }}@if ($row && in_array($row['level'], ['critical', 'elevated'], true)) <span class="note">· liegt bei Lage „{{ Labels::LEVEL[$row['level']] }}“</span>@endif @else<span class="note">nicht angegeben (Datenlücke) – unten ergänzen</span>@endif</td></tr>
        <tr><th>Nachweise</th><td><span class="chip" style="background:{{ SupplierDocs::COLOR[$summary['key']] }}18;color:{{ SupplierDocs::COLOR[$summary['key']] }}">{{ SupplierDocs::LABEL[$summary['key']] }}</span> @if ($summary['total'])<span class="note">· {{ $summary['valid'] }} gültig, {{ $summary['soon'] }} bald ablaufend, {{ $summary['expired'] }} abgelaufen</span>@endif</td></tr>
        @if ($row && ! empty($row['adjustments']))<tr><th>Wirkung Ihrer Angaben</th><td>@foreach ($row['adjustments'] as $adj)<span class="note" style="color:var(--text)">· {{ $adj }}</span><br>@endforeach</td></tr>@endif
    </tbody></table></div>
    <p class="note" style="margin:10px 0 0">Die Lage kommt aus öffentlichen Daten zum Standort (Stand siehe „Heute“). Nachweise und Notiz sind Ihre eigenen Angaben, nicht geprüft; sie beeinflussen die Lage nicht. Einkaufsanteil und Lagerreichweite wirken nur auf die Dringlichkeit – ab {{ config('supplierradar_methodik.share_high') }} % Anteil wird die Wichtigkeit eine Stufe höher gerechnet, ab {{ config('supplierradar_methodik.stock_ok_days') }} Tagen Lager sinkt die Dringlichkeit eine Stufe, unter {{ config('supplierradar_methodik.stock_low_days') }} Tagen steigt sie.</p>
    <p style="margin:12px 0 0"><a class="btn" href="{{ route('supplier.card', $supplier) }}">Als PDF (für Audits)</a></p>
</div>

@include('supplier.partials.news', ['news' => $news, 'countryName' => $row['country_name'] ?? $supplier->country])

@if ($supplier->category === 'duenger')
<div class="panel"><strong>Düngerpreise im Blick behalten.</strong> Für Harnstoff, DAP, Kali und Rohphosphat zeigt das Rohstoff-Radar die Weltmarktpreise (Monatswerte der Weltbank, etwa 1 Monat Verzug).
    @if ($canCommodity)<a href="{{ route('commodity.list', ['gruppe' => 'duenger']) }}" style="color:var(--accent)">Düngemittel öffnen ›</a>@endif
    <span class="note">Für Pflanzenschutzmittel liegen uns keine Preisdaten vor.</span></div>
@endif

<h2 class="sec">Einstellungen</h2>
<div class="panel">
    <form method="post" action="{{ route('supplier.update', $supplier) }}" class="formgrid" style="margin-bottom:14px">@csrf
        <label>Wichtigkeit für Ihr Unternehmen<select name="importance"><option value="high" @selected($supplier->importance === 'high')>Hoch</option><option value="mid" @selected($supplier->importance === 'mid')>Mittel</option><option value="low" @selected($supplier->importance === 'low')>Niedrig</option></select></label>
        <label>Ersatzlieferant vorhanden<select name="replacement"><option value="0" @selected(! $supplier->replacement)>nein</option><option value="1" @selected($supplier->replacement)>ja</option></select></label>
        <label>Einkaufsanteil in % (optional)<input type="number" name="share_pct" min="0" max="100" step="1" value="{{ $supplier->share_pct }}" placeholder="z. B. 25"></label>
        <label>Lagerreichweite in Tagen (optional)<input type="number" name="stock_days" min="0" max="3650" step="1" value="{{ $supplier->stock_days }}" placeholder="z. B. 30"></label>
        <label>Jahreseinkauf in Euro (optional)<input type="number" name="annual_spend" min="0" step="1" value="{{ $supplier->annual_spend }}" placeholder="z. B. 250000"></label>
        <label style="grid-column:1/-1">Meine Notiz (nur für mich sichtbar)<input name="note" maxlength="500" value="{{ $supplier->note }}" placeholder="z. B. Audit im März"></label>
        <div style="align-self:end"><button class="btn" type="submit">Speichern</button></div>
    </form>
    <form method="post" action="{{ route('app.alerts.store') }}" class="formgrid" style="margin-bottom:14px">@csrf
        <input type="hidden" name="radar" value="supplier"><input type="hidden" name="subject" value="{{ $supplier->id }}">
        <label>Alarm per E-Mail ab Stufe<select name="min_level"><option value="off">Aus</option>@foreach (\App\Models\LevelAlert::LEVELS as $k => $l)<option value="{{ $k }}" @selected($alertLevel === $k)>{{ $l }}</option>@endforeach</select></label>
        <div style="align-self:end"><button class="btn" type="submit">Alarm speichern</button></div>
    </form>
    <form method="post" action="{{ route('supplier.delete', $supplier) }}" onsubmit="return confirm('Lieferant löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">Lieferant löschen</button></form>
</div>

<h2 class="sec">Stammdaten ändern</h2>
<form method="post" action="{{ route('supplier.update', $supplier) }}" class="panel formgrid">
    @csrf
    <label>Name<input name="name" required maxlength="80" value="{{ $supplier->name }}"></label>
    <label>Land<select name="country" required>@foreach ($countries as $iso => $n)<option value="{{ $iso }}" @selected($supplier->country === $iso)>{{ $n }}</option>@endforeach</select></label>
    <label>Ort oder Region<input name="place" maxlength="80" value="{{ $supplier->place }}"></label>
    <label>Warengruppe<select name="category"><option value="">– keine Angabe –</option>@foreach ($categories as $k => $l)<option value="{{ $k }}" @selected($supplier->category === $k)>{{ $l }}</option>@endforeach</select></label>
    <label>Produkt<input name="goods" maxlength="120" value="{{ $supplier->goods }}"></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Änderungen speichern</button></div>
</form>

<h2 class="sec">Nachweise</h2>
<div class="panel">
@if ($docs->isEmpty())
    <p style="margin:0">Noch nicht erfasst. Tragen Sie Zertifikate, Versicherungen oder Verträge mit „gültig bis“ ein – Sie bekommen eine Erinnerung 60, 30 und 7 Tage vorher und bei Ablauf.</p>
@else
    <div class="en-scroll"><table class="en-table">
        <thead><tr><th>Art</th><th>Aussteller</th><th>Nummer</th><th>Gültig bis</th><th>Status</th><th>Notiz</th><th></th></tr></thead><tbody>
        @foreach ($docs as $d)
            @php $m = $d["model"]; $st = $d["status"]; @endphp
            <tr><td><strong>{{ $types[$m->type] ?? $m->type }}</strong></td><td>{{ $m->issuer ?: '–' }}</td><td>{{ $m->reference ?: '–' }}</td><td>{{ $m->valid_until->format('d.m.Y') }}</td>
                <td><span class="chip" style="background:{{ SupplierDocs::COLOR[$st['key']] }}18;color:{{ SupplierDocs::COLOR[$st['key']] }}">{{ SupplierDocs::LABEL[$st['key']] }}</span><br><span class="note">{{ $st['days'] < 0 ? 'seit '.abs($st['days']).' Tag(en)' : 'noch '.$st['days'].' Tag(e)' }}</span></td>
                <td class="note">{{ $m->note }}</td>
                <td><form method="post" action="{{ route('supplier.doc.delete', [$supplier, $m]) }}" onsubmit="return confirm('Nachweis löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">Löschen</button></form></td></tr>
        @endforeach
        </tbody></table></div>
@endif
</div>

<h2 class="sec" id="neu">Nachweis eintragen</h2>
<form method="post" action="{{ route('supplier.doc.store', $supplier) }}" class="panel formgrid">
    @csrf
    <label>Art<select name="type" required>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label>Gültig bis<input type="date" name="valid_until" required value="{{ old('valid_until') }}"></label>
    <label>Aussteller (optional)<input name="issuer" maxlength="80" value="{{ old('issuer') }}"></label>
    <label>Nummer (optional)<input name="reference" maxlength="80" value="{{ old('reference') }}"></label>
    <label>Notiz (optional)<input name="note" maxlength="300" value="{{ old('note') }}"></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Nachweis speichern</button></div>
</form>
<p class="note">🔒 Nur Sie sehen Ihre Einträge – andere Nutzer und auch die Verwaltung nicht. Es gibt kein Teilen zwischen Nutzern.</p>
@endsection
