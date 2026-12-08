@php($c = \App\Modules\FreshRadar\Risk\Labels::LEVEL_COLOR[$r['level']] ?? '#6E6E73')
<div class="en-card" style="border-left:6px solid {{ $c }}">
    <span class="tag">Lage</span><h3>{{ $r['name'] }}</h3>
    <div>@include('partials.level-chip', ['level' => $r['level']]) <span class="note">{{ \App\Modules\FreshRadar\Risk\Labels::URGENCY[$r['urgency']] }}</span></div>
    <p style="color:var(--text)">{{ $r['headline'] }}</p>
    @foreach ($r['dimensions'] as $d)
        <div style="margin-top:10px;font-size:14px"><div style="display:flex;justify-content:space-between;gap:8px"><span>{{ $d['label'] }}</span><span class="note" style="white-space:nowrap">{{ $d['score'] === null ? 'Datenlücke' : $d['score'].' von '.$d['max'] }}</span></div>
            <div class="bar"><i style="width:{{ $d['score'] === null ? 0 : round($d['score'] / $d['max'] * 100) }}%;background:{{ $c }}"></i></div>
            <span class="note">{{ $d['text'] }}</span></div>
    @endforeach
    @if ($r['missing'] > 0 && $r['level'] !== 'unclear')<p class="note">{{ $r['missing'] }} {{ $r['missing'] === 1 ? 'Dimension hat' : 'Dimensionen haben' }} keine Daten und {{ $r['missing'] === 1 ? 'zählt' : 'zählen' }} nicht mit – die Bewertung ist vorsichtig zu lesen.</p>@endif
</div>
