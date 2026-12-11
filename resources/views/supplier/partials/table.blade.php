@php
    use App\Modules\FreshRadar\Risk\Labels;
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
@endphp
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>Lieferant</th><th class="{{ ! empty($manage) ? 'hide-sm' : '' }}">Standort</th><th>Lage</th><th class="{{ ! empty($manage) ? 'hide-sm' : '' }}">Handlung</th>@if (empty($manage))<th>Verlauf</th><th>Warum</th>@else<th class="hide-sm">Nachweise</th><th></th>@endif</tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr>
            <td><strong>@if (! empty($manage))<a href="{{ route('supplier.show', $r['id']) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</strong>@if (! empty($manage))<br><span class="note show-sm">{{ $r['country_name'] }}</span>@endif @if ($r['what'] ?? $r['goods'])<br><span class="note">{{ $r['what'] ?? $r['goods'] }}</span>@endif</td>
            <td class="{{ ! empty($manage) ? 'hide-sm' : '' }}">{{ $r['country_name'] }}@if ($r['place'])<br><span class="note">{{ $r['place'] }}</span>@endif</td>
            <td>@include('partials.level-chip', ['level' => $r['level']])</td>
            <td class="{{ ! empty($manage) ? 'hide-sm' : '' }}">{{ Labels::URGENCY[$r['urgency']] }}@foreach ($r['adjustments'] ?? [] as $adj)<br><span class="note">{{ $adj }}</span>@endforeach</td>
            @if (empty($manage))
            <td style="min-width:90px"><span class="sparkbox">@include('partials.spark', ['series' => ($series ?? [])[$r['id']] ?? []])</span></td>
            <td class="note">
                @if ($r['level'] === 'unclear')Datenlücke: zu wenig Daten für eine Bewertung – das ist keine Entwarnung.
                @elseif ($r['reasons']){{ implode(' · ', array_slice($r['reasons'], 0, 3)) }}
                @else Keine Auffälligkeit.@endif
                @if ($r['gaps'] && $r['level'] !== 'unclear')<br>Ohne Daten: {{ implode('; ', array_map(fn ($g) => explode(' – ', $g)[0], $r['gaps'])) }} (Datenlücke).@endif
            </td>
            @endif
            @if (! empty($manage))
                @php($ds = ($docs ?? [])[$r['id']] ?? ['key' => 'none'])
                <td class="hide-sm"><a href="{{ route('supplier.show', $r['id']) }}#neu" style="text-decoration:none"><span class="chip" style="background:{{ \App\Modules\SupplierRadar\Services\SupplierDocs::COLOR[$ds['key']] }}18;color:{{ \App\Modules\SupplierRadar\Services\SupplierDocs::COLOR[$ds['key']] }}">{{ \App\Modules\SupplierRadar\Services\SupplierDocs::LABEL[$ds['key']] }}</span></a></td>
                <td class="rowlink"><a href="{{ route('supplier.show', $r['id']) }}" style="color:var(--accent)">Öffnen ›</a></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table></div>
