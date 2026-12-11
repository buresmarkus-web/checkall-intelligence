@extends('layouts.app', ['title' => 'Lieferanten – So wird bewertet'])
@php($m = config('supplierradar_methodik'))
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">SupplierRadar (Beta) · Methodik {{ $m['version'] }} seit {{ \Illuminate\Support\Carbon::parse($m['since'])->format('d.m.Y') }}</p>

<h2 class="sec">Was bewertet wird – und was nicht</h2>
<div class="panel"><p style="margin:0">Das Radar bewertet <strong>Orte und Länder</strong>, in denen Ihre Lieferanten sitzen – <strong>nicht die Firmen</strong>. Es sagt nichts über Bonität, Insolvenzrisiko, Qualität oder Lieferfähigkeit eines Unternehmens und ist kein Compliance-Screening.</p></div>

<h2 class="sec">So kommt die Lage zustande</h2>
<div class="panel">
    <p style="margin:0 0 10px">Je Standort werden vier Dimensionen mit Punkten bewertet. Die Lage ist der Anteil der erreichten Punkte an den möglichen Punkten der Dimensionen, für die Daten vorliegen: <strong>Beobachten</strong> ab {{ $m['levels']['watch'] * 100 }} %, <strong>Erhöht</strong> ab {{ $m['levels']['elevated'] * 100 }} %, <strong>Kritisch</strong> ab {{ $m['levels']['critical'] * 100 }} %.</p>
    <ul style="margin:0;padding-left:20px;line-height:1.7">
        <li><strong>{{ $m['dimensions']['natur']['label'] }}</strong> (bis {{ $m['dimensions']['natur']['max'] }} Punkte): laufende Naturereignisse mit Alarmstufe Orange oder Rot (GDACS) und amtliche Wetterwarnungen (nur Länder mit Warndienst; sonst steht „nicht abgedeckt“ – nie „keine Warnung“).</li>
        <li><strong>{{ $m['dimensions']['sicherheit']['label'] }}</strong> (bis {{ $m['dimensions']['sicherheit']['max'] }}): Hinweise des Auswärtigen Amts, unverändert übernommen. Reisewarnung 3, Teil- oder situationsbedingte Warnung 2, teilweise situationsbedingt 1.</li>
        <li><strong>{{ $m['dimensions']['stabilitaet']['label'] }}</strong> (bis {{ $m['dimensions']['stabilitaet']['max'] }}): Jahreswert der Weltbank (−2,5 bis +2,5); ab −0,5 ein Punkt, ab −1,0 zwei Punkte. Ein Jahreswert ist kein Tagessignal.</li>
        <li><strong>{{ $m['dimensions']['sanktionen']['label'] }}</strong> (bis {{ $m['dimensions']['sanktionen']['max'] }}): Besteht ein EU-Sanktionsprogramm gegen das Land? Nur Länderebene – kein Abgleich von Firmennamen.</li>
    </ul>
</div>

<h2 class="sec">Unklar statt Entwarnung</h2>
<div class="panel"><p style="margin:0">Haben weniger als {{ $m['min_dimensions'] }} Dimensionen Daten, steht <strong>„Unklar“</strong> – das ist keine Entwarnung. Dimensionen ohne Daten zählen nicht mit und sind als Datenlücke genannt. Es werden nie Ersatzwerte angezeigt.</p></div>

<h2 class="sec">Handlung</h2>
<div class="panel"><p style="margin:0">Die Handlung ergibt sich aus Lage und der Wichtigkeit, die Sie dem Lieferanten geben. Ist ein <strong>Ersatzlieferant vorhanden</strong> oder reicht Ihr <strong>Lager</strong> mindestens {{ config('supplierradar_methodik.stock_ok_days') }} Tage, sinkt die Dringlichkeit um eine Stufe (zusammen höchstens eine); reicht das Lager nur noch weniger als {{ config('supplierradar_methodik.stock_low_days') }} Tage, steigt sie um eine Stufe. Hat der Lieferant einen <strong>Einkaufsanteil</strong> von mindestens {{ config('supplierradar_methodik.share_high') }} %, wird seine Wichtigkeit eine Stufe höher gerechnet. Das gilt nur, wenn Sie es angeben, und steht jeweils dabei. Die Schwellen sind Startwerte und werden mit dem Verlauf der Messwerte überprüft.</p></div>
@endsection
