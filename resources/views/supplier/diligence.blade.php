@extends('layouts.app', ['title' => 'Lieferanten – Sorgfaltspflichten'])
@section('content')
@php
    use App\Modules\FreshRadar\Risk\Labels;
    use App\Modules\SupplierRadar\Services\SupplierDiligence;
    use App\Modules\SupplierRadar\Services\SupplierDocs;
    $types = config('supplier.documents.diligence');
    $labels = config('supplier.documents.types');
@endphp
<h1 class="page">Sorgfaltspflichten <span class="beta">Beta</span></h1>
<p class="sub">Welche Lieferanten sollten Sie zuerst prüfen – und was fehlt Ihnen noch an Unterlagen? Eine Hilfe für Ihre Dokumentation (z. B. Lieferkettengesetz, EUDR).</p>
<div class="panel" style="color:var(--muted)"><strong style="color:var(--text)">Keine Rechtsberatung.</strong> {{ str_replace('Hilfe für Ihre eigene Dokumentation. Keine Rechtsberatung. ', '', SupplierDiligence::DISCLAIMER) }} {{ SupplierDiligence::LIMITS }}</div>

<h2 class="sec">Ihre Lieferanten – wichtigste Prüfung zuerst</h2>
@if ($rows === [])
    <div class="panel">Noch keine Lieferanten eingetragen. <a href="{{ route('supplier.list') }}#neu" style="color:var(--accent)">Lieferanten eintragen ›</a> oder <a href="{{ route('supplier.list') }}#import" style="color:var(--accent)">aus Excel importieren ›</a></div>
@else
    <div class="panel"><div class="en-scroll"><table class="en-table">
        <thead><tr><th>Lieferant</th><th>Land und Länderrisiko</th>@foreach ($types as $t)<th>{{ $labels[$t] }}</th>@endforeach<th></th></tr></thead><tbody>
        @foreach ($rows as $r)
            <tr><td><strong><a href="{{ route('supplier.show', $r['id']) }}" style="color:inherit">{{ $r['name'] }}</a></strong></td>
                <td>{{ $r['country_name'] }} @include('partials.level-chip', ['level' => $r['level']])<br><span class="note">{{ SupplierDiligence::levelText($r) }}</span></td>
                @foreach ($types as $t)@php($c = $r['cells'][$t])
                    <td><span class="chip" style="background:{{ SupplierDocs::COLOR[$c['key']] }}18;color:{{ SupplierDocs::COLOR[$c['key']] }}">{{ SupplierDiligence::cellLabel($c) }}</span></td>
                @endforeach
                <td><a href="{{ route('supplier.show', $r['id']) }}#neu" style="color:var(--accent)">Eintragen ›</a></td></tr>
        @endforeach
        </tbody></table></div>
        <p class="note" style="margin:10px 0 0">Reihenfolge: zuerst Lieferanten in Ländern mit höherem Risiko, darunter die mit den meisten fehlenden oder abgelaufenen Unterlagen. „Datenlücke“ heißt: für das Land reichen unsere Daten nicht – bitte selbst prüfen (das ist keine Entwarnung).</p></div>
    <p><a class="btn" href="{{ route('supplier.diligence.export', 'pdf') }}">Als PDF</a> <a class="btn" href="{{ route('supplier.diligence.export', 'csv') }}" style="margin-left:6px">Für Excel (CSV)</a></p>
@endif

<h2 class="sec">So nutzen Sie die Seite</h2>
<div class="panel"><ol style="margin:0;padding-left:20px;line-height:1.7">
    <li>Pro Lieferant tragen Sie unter „Nachweise“ ein, was Sie haben: unterzeichneten Verhaltenskodex, Selbstauskunft, Ihre Risikoanalyse und – falls relevant – den EUDR-Nachweis, jeweils mit „gültig bis“ (z. B. Datum der nächsten Überprüfung).</li>
    <li>Sie bekommen eine Erinnerung vor Ablauf, und diese Seite zeigt, wo noch etwas fehlt.</li>
    <li>Der Export fasst alles mit Datum zusammen – als Gedächtnisstütze für Ihre eigene Risikoanalyse, nicht als Ersatz dafür.</li>
</ol></div>
@endsection
