@extends('layouts.app', ['title' => 'Lieferanten – KI-Einschätzung'])
@section('content')
<h1 class="page">{{ __('KI-Einschätzung · Lieferanten') }} <span class="beta">Beta</span></h1>
<p class="sub"><strong>{{ __('KI-generiert, nicht Teil der Lage.') }}</strong> Jede Aussage wird im Code gegen die vorliegenden Messwerte bzw. echte Suchtreffer geprüft. Wo der Beleg fehlt, wird sie nicht gezeigt. Die KI bewertet Länder und Orte, nie einzelne Firmen.</p>
@if ($aiOff)
    <div class="panel">Die KI-Einschätzung ist derzeit nicht aktiv. Alle Zahlen, Lagen und Handlungen im Radar sind davon nicht betroffen.</div>
@else
    <div class="panel" style="margin-bottom:18px"><span class="note">Die Einschätzung betrifft die Lieferländer aller Konten (ohne Namen von Lieferanten oder Kunden) und ist für alle gleich.</span></div>
    @include('partials.ai-groups', ['radar' => 'supplier'])
@endif
@endsection
