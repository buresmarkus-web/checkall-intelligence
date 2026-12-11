@extends('layouts.app', ['title' => 'Logistik – Strecke ändern'])
@section('content')
<p class="note" style="margin:0 0 6px"><a href="{{ route('logistics.routes') }}" style="color:var(--accent)">‹ Meine Routen</a></p>
<h1 class="page">{{ $route->name }}</h1>
<p class="sub">{{ $modes[$route->mode]['name'] ?? $route->mode }}. Verkehrsträger und Stationen ändern Sie, indem Sie die Strecke neu anlegen.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif
<form method="post" action="{{ route('logistics.routes.update', $route) }}" class="panel formgrid">
    @csrf
    <label>Von – Land<select name="from_country" required><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $n)<option value="{{ $iso }}" @selected($route->from_country === $iso)>{{ $n }}</option>@endforeach</select></label>
    <label>Von – Ort<input name="from_place" maxlength="80" value="{{ $route->from_place }}"></label>
    <label>Nach – Land<select name="to_country" required><option value="">– bitte wählen –</option>@foreach ($countries as $iso => $n)<option value="{{ $iso }}" @selected($route->to_country === $iso)>{{ $n }}</option>@endforeach</select></label>
    <label>Nach – Ort<input name="to_place" maxlength="80" value="{{ $route->to_place }}"></label>
    <label>Name der Strecke<input name="name" required maxlength="80" value="{{ $route->name }}"></label>
    <label>Wichtigkeit<select name="importance"><option value="high" @selected($route->importance === 'high')>Hoch</option><option value="mid" @selected($route->importance === 'mid')>Mittel</option><option value="low" @selected($route->importance === 'low')>Niedrig</option></select></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Speichern</button></div>
</form>

<h2 class="sec">Alarm und Löschen</h2>
<div class="panel">
    <form method="post" action="{{ route('app.alerts.store') }}" class="formgrid" style="margin-bottom:14px">@csrf
        <input type="hidden" name="radar" value="logistics"><input type="hidden" name="subject" value="route:{{ $route->id }}">
        <label>Alarm per E-Mail ab Stufe<select name="min_level"><option value="off">Aus</option>@foreach (\App\Models\LevelAlert::LEVELS as $k => $l)<option value="{{ $k }}" @selected($alertLevel === $k)>{{ $l }}</option>@endforeach</select></label>
        <div style="align-self:end"><button class="btn" type="submit">Alarm speichern</button></div>
    </form>
    <form method="post" action="{{ route('logistics.routes.delete', $route) }}" onsubmit="return confirm('Strecke löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">Strecke löschen</button></form>
</div>
@endsection
