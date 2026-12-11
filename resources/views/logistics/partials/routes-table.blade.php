@php
    use App\Modules\FreshRadar\Risk\Labels;
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
@endphp
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>Strecke</th><th class="{{ ! empty($manage) ? 'hide-sm' : '' }}">Verkehrsträger</th><th>Lage</th><th class="{{ ! empty($manage) ? 'hide-sm' : '' }}">Handlung</th>@if (empty($manage))<th>Verlauf</th>@endif<th class="{{ ! empty($manage) ? 'hide-sm' : '' }}">Warum</th>@if (! empty($manage))<th></th>@endif</tr></thead>
    <tbody>
    @foreach ($routes as $r)
        <tr>
            <td><strong>@if (! empty($manage))<a href="{{ route('logistics.routes.edit', $r['id']) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</strong>@if (! empty($r['ends']) && $r['ends'] !== $r['name'])<br><span class="note">{{ $r['ends'] }}</span>@elseif (empty($r['ends']))<br><span class="note">Start und Ziel fehlen – bitte ergänzen</span>@endif</td>
            <td style="white-space:nowrap" class="{{ ! empty($manage) ? 'hide-sm' : '' }}">@include('logistics.partials.mode-icon', ['mode' => $r['mode'], 'size' => 18]){{ $r['mode_name'] }}</td>
            <td>@include('partials.level-chip', ['level' => $r['level']])</td>
            <td class="{{ ! empty($manage) ? 'hide-sm' : '' }}">{{ Labels::URGENCY[$r['urgency']] }}</td>
            @if (empty($manage))<td style="min-width:90px"><span class="sparkbox">@include('partials.spark', ['series' => $routeSeries[$r['id']] ?? []])</span></td>@endif
            <td class="note {{ ! empty($manage) ? 'hide-sm' : '' }}">
                @if ($r['reasons']){{ implode(' · ', array_slice($r['reasons'], 0, 3)) }}@elseif ($r['level'] === 'unclear')Datenlücke: weder der Verkehrsträger noch die gewählten Stationen haben aktuelle Daten.@else Keine Auffälligkeit auf dieser Strecke.@endif
                @if ($r['gaps'])<br>Ohne Daten: {{ implode(', ', $r['gaps']) }} (Datenlücke, nicht „in Ordnung“).@endif
            </td>
            @if (! empty($manage))
                <td class="rowlink"><a href="{{ route('logistics.routes.edit', $r['id']) }}" style="color:var(--accent)">Öffnen ›</a></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table></div>
