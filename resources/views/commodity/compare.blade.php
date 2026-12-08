@extends('layouts.app', ['title' => 'Märkte im Vergleich', 'radarKey' => 'commodity'])
@section('content')
@php($all = collect($rows))
<h1 class="page">{{ __('Märkte im Vergleich') }}</h1>
<p class="sub">Die Weltmarktpreise sind für Österreich, Deutschland und die Schweiz gleich (notiert in US-Dollar). Unterschiedlich sind die Währung, die Herkunft der Importe und die Wichtigkeit – deshalb kann die Lage je Markt abweichen.</p>
@if (count($markets) < 2)
    <div class="panel">Ihr Konto hat nur einen Markt. Weitere Märkte schaltet der Administrator frei.</div>
@endif
@foreach ($groups as $gk => $g)
    @php($part = $all->where('group', $gk)->values()->all())
    @if ($part)
        <h2 class="sec">{{ is_array($g) ? $g['label'] : $g }}</h2>
        <div class="panel">@include('partials.compare-table', ['rows' => $part, 'markets' => $markets, 'first' => 'Rohstoff', 'link' => fn ($r) => route('commodity.show', $r['key'])])</div>
    @endif
@endforeach
<p class="note">Anfälligkeit = Konzentration der Lieferländer laut Zoll. Für die Schweiz ist die Zollstatistik für Rohstoffe noch nicht angebunden (dort keine Angabe).</p>
@endsection
