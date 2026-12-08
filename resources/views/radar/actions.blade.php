@extends('layouts.app', ['title' => 'Maßnahmen'])
@php
    use App\Modules\FreshRadar\Models\Action;
    use App\Modules\FreshRadar\Risk\Labels;
    $stCol = ['open' => '#C93400', 'doing' => '#0071E3', 'done' => '#248A3D'];
    $prefix = $radar === 'energy' ? 'energy' : 'commodity';
@endphp
@section('content')
<h1 class="page">{{ __('Maßnahmen') }}</h1>
<p class="sub">Was ist zu tun, wer macht es, bis wann? Eigene Maßnahmen sieht nur Sie – außer Sie teilen sie mit allen Angemeldeten.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

<h2 class="sec">{{ __('Vorschläge aus der aktuellen Lage') }}</h2>
<div class="panel">
@forelse ($suggestions as $s)
    <div style="padding:12px 0;{{ ! $loop->first ? 'border-top:1px solid #E8E8ED' : '' }}">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><strong>{{ $s['name'] }}</strong> @include('partials.level-chip', ['level' => $s['level']]) <span class="note">{{ Labels::URGENCY[$s['urgency']] }}{{ ! empty($s['mine']) ? ' · auf Ihrer Liste' : '' }}</span></div>
        @foreach ($s['texts'] as $t)
            <form method="post" action="{{ route($prefix.'.actions.store') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:6px 0 0">@csrf
                <input type="hidden" name="title" value="{{ \Illuminate\Support\Str::limit($t, 160, '') }}"><input type="hidden" name="product_key" value="{{ $s['key'] }}">
                <span style="flex:1 1 280px">{{ $t }}</span><button class="linkbtn" type="submit" style="font-weight:600">{{ __('Als Maßnahme anlegen') }}</button>
            </form>
        @endforeach
    </div>
@empty
    <p style="margin:0">Aktuell gibt es keinen Anlass für Vorschläge: Keine Position liegt bei „Hohe Aufmerksamkeit“ oder „Sofort prüfen“.</p>
@endforelse
    <p class="note" style="margin:12px 0 0">Die Vorschläge folgen festen Regeln (Handlung aus Lage × Wichtigkeit, Version {{ $version }}). Sie sind eine allgemeine Orientierung, keine Prognose und keine Beratung – Sie entscheiden, was für Ihr Unternehmen passt.</p>
</div>

<h2 class="sec">{{ __('Meine Maßnahmen') }}</h2>
<div class="seg">
    <a href="{{ route($prefix.'.actions') }}" @class(['on' => ! $status])>{{ __('Offen') }}</a>
    @foreach (Action::STATUS as $k => $l)<a href="{{ route($prefix.'.actions', ['status' => $k]) }}" @class(['on' => $status === $k])>{{ $l }}</a>@endforeach
</div>
<div class="list">
@forelse ($list as $a)
    <div class="row action" style="grid-template-columns:minmax(220px,2fr) minmax(130px,1fr) minmax(120px,.8fr) auto">
        <div class="who"><b>{{ $a->title }}</b>
            <small>@if ($a->product_key && isset($subjects[$a->product_key])){{ $subjects[$a->product_key] }} · @endif{{ $a->shared ? 'geteilt von '.($a->user->name ?? '–') : 'nur für mich' }}</small>
            @if ($a->note)<small>{{ $a->note }}</small>@endif</div>
        <div class="cell"><small>{{ __('Besitzer') }}</small><b>{{ $a->owner ?: '–' }}</b></div>
        <div class="cell"><small>{{ __('Frist') }}</small><b style="{{ $a->due_date && $a->status !== 'done' && $a->due_date->isPast() ? 'color:#C0261E' : '' }}">{{ $a->due_date?->format('d.m.Y') ?? '–' }}</b></div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <span class="chip" style="background:{{ $stCol[$a->status] }}18;color:{{ $stCol[$a->status] }}">{{ Action::STATUS[$a->status] }}</span>
            @foreach (Action::STATUS as $k => $l)@if ($k !== $a->status)
                <form method="post" action="{{ route($prefix.'.actions.status', $a) }}">@csrf<input type="hidden" name="status" value="{{ $k }}"><button class="linkbtn" type="submit" style="font-size:13px">{{ $l }}</button></form>
            @endif @endforeach
            @if ($a->user_id === $me)<form method="post" action="{{ route($prefix.'.actions.delete', $a) }}" onsubmit="return confirm('Maßnahme löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="font-size:13px;color:#C0261E">{{ __('Löschen') }}</button></form>@endif
        </div>
    </div>
@empty
    <div class="row"><div class="who"><b>Keine Maßnahmen{{ $status ? ' mit diesem Status' : ' offen' }}.</b></div></div>
@endforelse
</div>

<h2 class="sec" id="neu">{{ __('Neue Maßnahme') }}</h2>
<form method="post" action="{{ route($prefix.'.actions.store') }}" class="panel formgrid">
    @csrf
    <label>{{ __('Was ist zu tun?') }}<input name="title" required maxlength="160" value="{{ old('title') }}"></label>
    <label>{{ $subjectLabel }} (optional)<select name="product_key"><option value="">–</option>@foreach ($subjects as $k => $n)<option value="{{ $k }}" @selected(old('product_key', $preselect) === $k)>{{ $n }}</option>@endforeach</select></label>
    <label>{{ __('Besitzer') }}<input name="owner" maxlength="80" value="{{ old('owner') }}" placeholder="Name oder Team"></label>
    <label>{{ __('Frist') }}<input type="date" name="due_date" value="{{ old('due_date') }}"></label>
    <label style="grid-column:1/-1">{{ __('Notiz') }}<input name="note" maxlength="1000" value="{{ old('note') }}"></label>
    <label style="flex-direction:row;display:flex;gap:8px;align-items:center;grid-column:1/-1"><input type="checkbox" name="shared" value="1" style="width:auto"> {{ __('Mit allen Angemeldeten teilen (mit meinem Namen)') }}</label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">{{ __('Maßnahme anlegen') }}</button></div>
</form>
@endsection
