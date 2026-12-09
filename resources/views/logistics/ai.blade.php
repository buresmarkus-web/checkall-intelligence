@extends('layouts.app', ['title' => 'Logistik – KI-Einschätzung'])
@section('content')
<h1 class="page">{{ __('KI-Einschätzung · Logistik') }} <span class="beta">Beta</span></h1>
<p class="sub"><strong>{{ __('KI-generiert, nicht Teil der Lage.') }}</strong> Jede Aussage wird im Code gegen die vorliegenden Messwerte bzw. echte Suchtreffer geprüft. Wo der Beleg fehlt, wird sie nicht gezeigt. Keine Buchungs- oder Routenempfehlung.</p>
@if ($aiOff)
    <div class="panel">Die KI-Einschätzung ist derzeit nicht aktiv. Alle Zahlen, Lagen und Handlungen im Radar sind davon nicht betroffen.</div>
@else
    <div class="panel" style="margin-bottom:18px"><span class="note">Die Einschätzung gilt für den europäischen Verkehr und ist für Österreich, Deutschland und die Schweiz gleich. Schiene und Straße außerhalb Deutschlands sind noch nicht angebunden (Datenlücke).</span></div>
    @include('partials.ai-groups', ['radar' => 'logistics'])
@endif
@endsection
