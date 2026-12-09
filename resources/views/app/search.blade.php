@extends('layouts.app', ['title' => 'Suche'])
@section('content')
<h1 class="page">{{ __('Suche') }}</h1>
<p class="sub">{{ __('Sorten, Rohstoffe, Energieträger, Verkehrsträger, Häfen, Autobahnen, Pegel, Flughäfen und Ihre Strecken.') }}</p>
<form method="get" action="{{ route('app.search') }}" class="panel" style="margin-bottom:22px">
    <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Was suchen Sie?') }}" autofocus aria-label="{{ __('Suche') }}" style="width:100%;font:inherit;font-size:19px;padding:12px 20px;border:0;border-radius:999px;background:var(--fill);color:var(--text)">
</form>
@if (mb_strlen($q) >= 2)
    @forelse ($groups as $g)
        <h2 class="sec">{{ __($g['title']) }}</h2>
        <div class="panel">@foreach ($g['items'] as $it)<a href="{{ $it['url'] }}" style="display:block;padding:9px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">{{ $it['name'] }} <span style="color:var(--accent)">›</span></a>@endforeach</div>
    @empty
        <div class="panel">{{ __('Nichts gefunden.') }}</div>
    @endforelse
@elseif ($q !== '')
    <p class="note">{{ __('Bitte mindestens zwei Zeichen eingeben.') }}</p>
@endif
@endsection
