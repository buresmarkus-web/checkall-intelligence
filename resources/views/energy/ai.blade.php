@extends('layouts.app', ['title' => 'Energie – KI-Einschätzung'])
@section('content')
<h1 class="page">KI-Einschätzung · {{ $profile['name'] }}</h1>
<p class="sub"><strong>{{ __('KI-generiert, nicht Teil der Lage.') }}</strong> Jede Aussage wird im Code gegen die vorliegenden Messwerte bzw. echte Suchtreffer geprüft. Wo der Beleg fehlt, wird sie nicht gezeigt. Keine Kauf- oder Verkaufsempfehlung.</p>
@if ($aiOff)
    <div class="panel">Die KI-Einschätzung ist derzeit nicht aktiv. Alle Zahlen, Lagen und Handlungen im Radar sind davon nicht betroffen.</div>
@else
@include('partials.ai-groups', ['radar' => 'energy'])
@endif
@endsection
