@extends('layouts.app', ['title' => 'Maßnahmen'])
@php
    use App\Modules\FreshRadar\Models\Action;
    $stCol = ['open' => '#C93400', 'doing' => '#0071E3', 'done' => '#248A3D'];
@endphp
@section('content')
<h1 class="page">Maßnahmen</h1>
<p class="sub">Was ist zu tun, wer macht es, bis wann? Eigene Maßnahmen sieht nur du – außer du teilst sie mit allen Angemeldeten.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

<div class="seg">
    <a href="{{ route('app.actions') }}" @class(['on' => ! $status])>Offen</a>
    @foreach (Action::STATUS as $k => $l)<a href="{{ route('app.actions', ['status' => $k]) }}" @class(['on' => $status === $k])>{{ $l }}</a>@endforeach
</div>

<div class="list">
@forelse ($list as $a)
    <div class="row action" style="grid-template-columns:minmax(220px,2fr) minmax(130px,1fr) minmax(120px,.8fr) auto">
        <div class="who"><b>{{ $a->title }}</b>
            <small>@if ($a->product_key && isset($products[$a->product_key]))<a href="{{ route('app.product', $a->product_key) }}" style="color:var(--accent)">{{ $products[$a->product_key] }}</a> · @endif
                {{ $a->shared ? 'geteilt von '.($a->user->name ?? '–') : 'nur für mich' }}</small>
            @if ($a->note)<small>{{ $a->note }}</small>@endif</div>
        <div class="cell"><small>Besitzer</small><b>{{ $a->owner ?: '–' }}</b></div>
        <div class="cell"><small>Frist</small><b style="{{ $a->due_date && $a->status !== 'done' && $a->due_date->isPast() ? 'color:#C0261E' : '' }}">{{ $a->due_date?->format('d.m.Y') ?? '–' }}{{ $a->due_date && $a->status !== 'done' && $a->due_date->isPast() ? ' (überfällig)' : '' }}</b></div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <span class="chip" style="background:{{ $stCol[$a->status] }}18;color:{{ $stCol[$a->status] }}">{{ Action::STATUS[$a->status] }}</span>
            @foreach (Action::STATUS as $k => $l)@if ($k !== $a->status)
                <form method="post" action="{{ route('app.actions.status', $a) }}">@csrf<input type="hidden" name="status" value="{{ $k }}"><button class="linkbtn" type="submit" style="font-size:13px">{{ $l }}</button></form>
            @endif @endforeach
            @if ($a->user_id === $me)<form method="post" action="{{ route('app.actions.delete', $a) }}" onsubmit="return confirm('Maßnahme löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="font-size:13px;color:#C0261E">Löschen</button></form>@endif
        </div>
    </div>
@empty
    <div class="row"><div class="who"><b>Keine Maßnahmen{{ $status ? ' mit diesem Status' : ' offen' }}.</b></div></div>
@endforelse
</div>

<h2 class="sec" id="neu">Neue Maßnahme</h2>
<form method="post" action="{{ route('app.actions.store') }}" class="panel formgrid">
    @csrf
    <label>Was ist zu tun?<input name="title" required maxlength="160" value="{{ old('title') }}" placeholder="z. B. Alternativlieferant für Erdbeeren anfragen"></label>
    <label>Sorte (optional)<select name="product_key"><option value="">–</option>@foreach ($products as $k => $n)<option value="{{ $k }}" @selected(old('product_key', $preselect) === $k)>{{ $n }}</option>@endforeach</select></label>
    <label>Besitzer<input name="owner" maxlength="80" value="{{ old('owner') }}" placeholder="Name oder Team"></label>
    <label>Frist<input type="date" name="due_date" value="{{ old('due_date') }}"></label>
    <label style="grid-column:1/-1">Notiz<input name="note" maxlength="1000" value="{{ old('note') }}"></label>
    <label style="flex-direction:row;display:flex;gap:8px;align-items:center;grid-column:1/-1"><input type="checkbox" name="shared" value="1" style="width:auto"> Mit allen Angemeldeten teilen (mit meinem Namen)</label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Maßnahme anlegen</button></div>
</form>
@endsection
