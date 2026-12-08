@extends('layouts.app', ['title' => 'Märkte im Vergleich', 'radarKey' => 'energy'])
@section('content')
<h1 class="page">{{ __('Märkte im Vergleich') }}</h1>
<p class="sub">Lage und Anfälligkeit je Energieträger in Österreich, Deutschland und der Schweiz nebeneinander. Preise und Netz sind je Markt verschieden; die Wichtigkeit ist je Markt hinterlegt.</p>
@if (count($markets) < 2)
    <div class="panel">Ihr Konto hat nur einen Markt. Weitere Märkte schaltet der Administrator frei.</div>
@endif
<div class="panel">@include('partials.compare-table', ['rows' => $rows, 'markets' => $markets, 'first' => 'Energieträger'])</div>
<p class="note">Anfälligkeit = Importabhängigkeit (Jahreswert, Eurostat) für Erdgas und Öl; für Strom und die Schweiz gibt es keinen Wert („Datenlücke“, hier nicht gezeigt).</p>
@endsection
