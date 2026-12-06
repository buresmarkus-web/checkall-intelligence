@extends('layouts.app', ['title' => 'Warengruppen'])
@section('content')
<h1 class="page">Warengruppen</h1>
<p class="sub">Wähle den Bereich, den du beobachten möchtest.</p>
<div class="tiles">
@foreach ($radars as $r)
    @php($on = $r['status'] === 'available' && ! empty($r['home']))
    @if ($on)<a class="tile" href="{{ route($r['home']) }}">@else<div class="tile off">@endif
        <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
        <div><h3>{{ $r['subtitle'] }}</h3><p>{{ $on ? 'Öffnen ›' : 'In Planung' }}</p></div>
    @if ($on)</a>@else</div>@endif
@endforeach
</div>
@endsection
