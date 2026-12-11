@php
    use App\Modules\FreshRadar\Risk\Labels;
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
@endphp
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>Strecke</th><th>Verkehrsträger</th><th>Lage</th><th>Handlung</th><th>Verlauf</th><th>Warum</th>@if (! empty($manage))<th>Wichtigkeit</th><th>Alarm ab</th><th></th>@endif</tr></thead>
    <tbody>
    @foreach ($routes as $r)
        <tr>
            <td><strong>@if (! empty($manage))<a href="{{ route('logistics.routes.edit', $r['id']) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</strong>@if (! empty($r['ends']) && $r['ends'] !== $r['name'])<br><span class="note">{{ $r['ends'] }}</span>@elseif (empty($r['ends']))<br><span class="note">Start und Ziel fehlen – bitte ergänzen</span>@endif</td>
            <td style="white-space:nowrap">@include('logistics.partials.mode-icon', ['mode' => $r['mode'], 'size' => 18]){{ $r['mode_name'] }}</td>
            <td>@include('partials.level-chip', ['level' => $r['level']])</td>
            <td>{{ Labels::URGENCY[$r['urgency']] }}</td>
            <td style="min-width:90px"><span class="sparkbox">@include('partials.spark', ['series' => $routeSeries[$r['id']] ?? []])</span></td>
            <td class="note">
                @if ($r['reasons']){{ implode(' · ', array_slice($r['reasons'], 0, 3)) }}@elseif ($r['level'] === 'unclear')Datenlücke: weder der Verkehrsträger noch die gewählten Knoten haben aktuelle Daten.@else Keine Auffälligkeit auf dieser Strecke.@endif
                @if ($r['gaps'])<br>Ohne Daten: {{ implode(', ', $r['gaps']) }} (Datenlücke, nicht „in Ordnung“).@endif
            </td>
            @if (! empty($manage))
                <td><form method="post" action="{{ route('logistics.routes.update', $r['id']) }}">@csrf
                    <select name="importance" onchange="this.form.submit()" aria-label="Wichtigkeit" style="border:1px solid var(--line);border-radius:999px;padding:6px 12px;font:inherit;background:var(--bg)">@foreach ($imp as $k => $l)<option value="{{ $k }}" @selected($r['importance'] === $k)>{{ $l }}</option>@endforeach</select></form></td>
                @php($alerts ??= \App\Models\LevelAlert::where('user_id', auth()->id())->where('radar', 'logistics')->pluck('min_level', 'subject')->all())
                <td><form method="post" action="{{ route('app.alerts.store') }}">@csrf<input type="hidden" name="radar" value="logistics"><input type="hidden" name="subject" value="route:{{ $r['id'] }}">
                    <select name="min_level" onchange="this.form.submit()" aria-label="Alarm ab Stufe" style="border:1px solid var(--line);border-radius:999px;padding:6px 12px;font:inherit;background:var(--bg)"><option value="off">Aus</option>@foreach (\App\Models\LevelAlert::LEVELS as $k => $l)<option value="{{ $k }}" @selected(($alerts['route:'.$r['id']] ?? null) === $k)>{{ $l }}</option>@endforeach</select></form></td>
                <td><form method="post" action="{{ route('logistics.routes.delete', $r['id']) }}" onsubmit="return confirm('Strecke löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">Löschen</button></form></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table></div>
