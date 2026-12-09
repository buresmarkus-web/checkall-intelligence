@extends('layouts.app', ['title' => 'Märkte im Vergleich', 'radarKey' => 'logistics'])
@section('content')
<h1 class="page">{{ __('Märkte im Vergleich') }} <span class="beta">Beta</span></h1>
<p class="sub">Lage je Verkehrsträger in Österreich, Deutschland und der Schweiz nebeneinander. Treibstoffpreise und Verkehrslage sind je Markt verschieden.</p>
@if (count($markets) < 2)
    <div class="panel">Ihr Konto hat nur einen Markt. Weitere Märkte schaltet der Administrator frei.</div>
@endif
<div class="panel">@include('partials.compare-table', ['rows' => $rows, 'markets' => $markets, 'first' => 'Verkehrsträger', 'modeIcons' => true])</div>
<p class="note">Seewege, Häfen und Wasserstände gelten europaweit und sind deshalb in allen Märkten gleich; Unterschiede kommen vor allem vom Treibstoffpreis. Straße und Schiene außerhalb Deutschlands: Datenlücke, bis die Quellen angebunden sind.</p>
@endsection
