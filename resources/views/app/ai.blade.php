@extends('layouts.app', ['title' => 'KI-Einschätzung'])
@section('content')
<h1 class="page">KI-Einschätzung</h1>
<p class="sub"><strong>KI-generiert, nicht Teil des Scores.</strong> Jede Aussage wird im Code gegen die vorliegenden Daten bzw. echte Suchtreffer geprüft. Wo der Beleg fehlt, wird sie nicht gezeigt.</p>
@if (! empty($aiOff))
    <div class="panel">Die KI-Einschätzung ist derzeit nicht aktiv. Alle Zahlen, Lagen und Handlungen im Radar sind davon nicht betroffen.</div>
@else
@if (\App\Support\Market::current() !== 'AT')
    <div class="panel" style="margin-bottom:18px"><span class="note">Die KI-Einschätzungen beziehen sich bisher auf die allgemeine Lage der Lieferketten (Herkunftsregionen, Wetter, Ereignisse) und sind noch nicht auf den Markt {{ \App\Support\Market::profile()['name'] }} zugeschnitten.</span></div>
@endif
@include('partials.ai-groups', ['radar' => 'fresh'])
@endif
@endsection
