@php($c = \App\Modules\FreshRadar\Risk\Labels::LEVEL_COLOR[$r['level']] ?? '#6E6E73')
<div class="en-card" style="border-left:6px solid {{ $c }}">
    <span class="tag">{{ __('Lage') }}</span><h3 style="display:flex;align-items:center">@if (! empty($r['mode']))@include('logistics.partials.mode-icon', ['mode' => $r['mode'], 'size' => 24])@endif{{ $r['name'] }}</h3>
    <div>@include('partials.level-chip', ['level' => $r['level']]) <span class="note">{{ \App\Modules\FreshRadar\Risk\Labels::URGENCY[$r['urgency']] }}</span></div>
    <p style="color:var(--text)">{{ $r['headline'] }}</p>
    @if (count(array_filter($series[$r['mode'] ?? ''] ?? [], fn ($v) => $v !== null)) >= 2)<div class="trendrow" style="margin-top:10px;display:flex;align-items:center;gap:10px"><span class="sparkbox" style="flex:1">@include('partials.spark', ['series' => $series[$r['mode']]])</span><span class="note" style="font-size:12px;white-space:nowrap">30 Tage</span></div>@endif
    @foreach ($r['dimensions'] as $d)
        @if ($d['score'] === null)
            <div style="margin-top:10px;font-size:14px"><div style="display:flex;justify-content:space-between;gap:8px;color:var(--muted)"><span>{{ $d['label'] }}</span><span style="white-space:nowrap">Datenlücke</span></div>
                <span class="note" style="font-size:12px">{{ preg_replace('/^Datenlücke: /', '', $d['text']) }}</span></div>
        @else
        <div style="margin-top:10px;font-size:14px"><div style="display:flex;justify-content:space-between;gap:8px"><span>{{ $d['label'] }}</span><span class="note" style="white-space:nowrap">{{ $d['score'] }} von {{ $d['max'] }}</span></div>
            <div class="bar"><i style="width:{{ round($d['score'] / $d['max'] * 100) }}%;background:{{ $c }}"></i></div>
            <span class="note">{{ $d['text'] }}</span></div>
        @endif
    @endforeach
    @if (isset($r['vulnerability']) && empty($noVuln))
        <div style="margin-top:14px;padding-top:10px;border-top:1px solid var(--line2);font-size:14px"><strong>{{ __('Anfälligkeit') }}</strong> <span class="note">{{ __('(dauerhaft, nicht in der Lage)') }}</span><br>
            @if ($r['vulnerability']['level'])<span class="chip" style="background:var(--surface)">{{ $r['vulnerability']['label'] }}</span> <span class="note">{{ $r['vulnerability']['text'] }}</span>@else<span class="note">{{ $r['vulnerability']['text'] }}</span>@endif
        </div>
    @endif
    @if ($r['missing'] > 0 && $r['level'] !== 'unclear')<p class="note">{{ $r['missing'] }} {{ $r['missing'] === 1 ? 'Dimension hat' : 'Dimensionen haben' }} keine Daten und {{ $r['missing'] === 1 ? 'zählt' : 'zählen' }} nicht mit – die Bewertung ist vorsichtig zu lesen.</p>@endif
</div>
