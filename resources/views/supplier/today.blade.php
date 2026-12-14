@extends('layouts.app', ['title' => 'Lieferanten – Heute'])
@section('content')
<h1 class="page">Heute · Lieferanten <span class="beta">Beta</span></h1>
<p class="sub">Wie sieht es dort aus, wo Ihre Lieferanten sitzen – und was heißt das für Sie? Bewertet werden Orte und Länder, nicht Firmen. Jede Zahl mit Quelle und Stand; wo es keine Daten gibt, steht „Datenlücke“. Methodik {{ config('supplierradar_methodik.version') }} · <a href="{{ route('supplier.explain') }}" style="color:var(--accent)">So wird bewertet</a></p>
@include('partials.legend')

<div class="panel" style="margin-bottom:22px"><strong>{{ __('So einfach geht es') }}</strong>
    <ol style="margin:8px 0 0;padding-left:20px;line-height:1.7"><li>{{ __('Sie tragen ein, wo Ihre Lieferanten sitzen.') }}</li><li>{{ __('Das Radar prüft für jeden Standort: Naturereignisse, Reisewarnungen, politische Lage, Sanktionen.') }}</li><li>{{ __('Sie sehen sofort, wo Sie hinschauen sollten – und bekommen auf Wunsch eine E-Mail.') }}</li></ol></div>

@include('partials.supplier-exposure', ['rows' => $rows])
<h2 class="sec">Meine Lieferanten</h2>
<div class="panel">
@if ($rows === [])
    <p style="margin:0">Hier sehen Sie nur, was für Sie zählt: Tragen Sie Ihre Lieferanten ein (Name, Land, was geliefert wird) – ohne Schnittstelle zu Ihrem System. <a href="{{ route('supplier.list') }}#neu" style="color:var(--accent)">Lieferanten eintragen ›</a></p>
@else
    @include('supplier.partials.table', ['rows' => $rows, 'series' => $series])
    <p class="note" style="margin:10px 0 0"><a href="{{ route('supplier.list') }}" style="color:var(--accent)">Lieferanten verwalten ›</a> · <a href="{{ route('supplier.countries') }}" style="color:var(--accent)">Länder ansehen ›</a> · Export: <a href="{{ route('supplier.export', 'pdf') }}" style="color:var(--accent)">PDF</a> · <a href="{{ route('supplier.export', 'csv') }}" style="color:var(--accent)">{{ __('CSV (Excel)') }}</a>@if ($asof) · Stand der Daten {{ $asof->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>
@endif
</div>

<h2 class="sec">Was fehlt noch (ehrlich)</h2>
<div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.7">
    <li><strong>Firmenbonität, Insolvenz, Cyber-Risiko:</strong> nicht frei verfügbar – bewusst nicht Teil des Radars. Bewertet wird der Standort, nicht das Unternehmen.</li>
    <li><strong>Konfliktereignisse:</strong> gute Quellen sind registrierungs- bzw. kostenpflichtig – Datenlücke.</li>
    <li><strong>Sanktionen:</strong> nur auf Länderebene (EU-Programme) – kein Namensabgleich und kein Compliance-Screening.</li>
    <li><strong>Häfen und Seewege, Lebensmittelwarnungen je Lieferland:</strong> folgen im nächsten Schritt.</li>
    <li><strong>Mehrstufige Lieferketten</strong> (Lieferanten Ihrer Lieferanten): nicht im Umfang.</li>
</ul></div>
@endsection
