@extends('layouts.app', ['title' => 'Rohstoffe – Liste'])
@section('content')
<h1 class="page">{{ __('Rohstoffe') }}</h1>
<p class="sub">Alle Rohstoffe mit Preis und Veränderung. Wählen Sie eine Gruppe oder suchen Sie.</p>
@include('commodity.partials.toolbar')
<div class="en-bar" style="margin-top:-6px">
    <span class="seg"><a href="{{ route('commodity.list', request()->only('w')) }}" @class(['on' => ! $group])>{{ __('Alle') }}</a>@foreach ($groups as $gk => $gn)<a href="{{ route('commodity.list', request()->only('w') + ['gruppe' => $gk]) }}" @class(['on' => $group === $gk])>{{ $gn }}</a>@endforeach</span>
    <form method="get" action="{{ route('commodity.list') }}" style="display:flex;gap:8px">
        @if ($group)<input type="hidden" name="gruppe" value="{{ $group }}">@endif @if ($usd)<input type="hidden" name="w" value="usd">@endif
        <input type="search" name="q" value="{{ $q }}" placeholder="Suchen, z. B. Kupfer" style="border:1px solid var(--line);border-radius:999px;padding:7px 14px;font:inherit;min-width:200px">
    </form>
</div>
@php($shown = $q === '' ? collect($items) : collect($items)->filter(fn ($i) => mb_stripos($i['name'], $q) !== false))
@include('commodity.partials.table', ['items' => $shown->all(), 'lage' => $lage])
@endsection
