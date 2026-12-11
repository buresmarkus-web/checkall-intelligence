@php
    use App\Modules\FreshRadar\Risk\Labels;
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
@endphp
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>Lieferant</th><th>Standort</th><th>Lage</th><th>Handlung</th><th>Verlauf</th><th>Warum</th>@if (! empty($manage))<th>Nachweise</th><th>Wichtigkeit</th><th>Ersatz</th><th>Alarm ab</th><th></th>@endif</tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr>
            <td><strong>@if (! empty($manage))<a href="{{ route('supplier.show', $r['id']) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</strong>@if ($r['what'] ?? $r['goods'])<br><span class="note">{{ $r['what'] ?? $r['goods'] }}</span>@endif</td>
            <td>{{ $r['country_name'] }}@if ($r['place'])<br><span class="note">{{ $r['place'] }}</span>@endif</td>
            <td>@include('partials.level-chip', ['level' => $r['level']])</td>
            <td>{{ Labels::URGENCY[$r['urgency']] }}@foreach ($r['adjustments'] ?? [] as $adj)<br><span class="note">{{ $adj }}</span>@endforeach</td>
            <td style="min-width:90px"><span class="sparkbox">@include('partials.spark', ['series' => ($series ?? [])[$r['id']] ?? []])</span></td>
            <td class="note">
                @if ($r['level'] === 'unclear')Datenlücke: zu wenig Daten für eine Bewertung – das ist keine Entwarnung.
                @elseif ($r['reasons']){{ implode(' · ', array_slice($r['reasons'], 0, 3)) }}
                @else Keine Auffälligkeit.@endif
                @if ($r['gaps'] && $r['level'] !== 'unclear')<br>Ohne Daten: {{ implode('; ', array_map(fn ($g) => explode(' – ', $g)[0], $r['gaps'])) }} (Datenlücke).@endif
            </td>
            @if (! empty($manage))
                @php($ds = ($docs ?? [])[$r['id']] ?? ['key' => 'none'])
                <td><a href="{{ route('supplier.show', $r['id']) }}#neu" style="text-decoration:none"><span class="chip" style="background:{{ \App\Modules\SupplierRadar\Services\SupplierDocs::COLOR[$ds['key']] }}18;color:{{ \App\Modules\SupplierRadar\Services\SupplierDocs::COLOR[$ds['key']] }}">{{ \App\Modules\SupplierRadar\Services\SupplierDocs::LABEL[$ds['key']] }}</span></a></td>
                <td><form method="post" action="{{ route('supplier.update', $r['id']) }}">@csrf<select name="importance" onchange="this.form.submit()" aria-label="Wichtigkeit" style="border:1px solid var(--line);border-radius:999px;padding:6px 12px;font:inherit;background:var(--bg);color:var(--text)">@foreach ($imp as $k => $l)<option value="{{ $k }}" @selected($r['importance_key'] === $k)>{{ $l }}</option>@endforeach</select></form></td>
                <td><form method="post" action="{{ route('supplier.update', $r['id']) }}">@csrf<select name="replacement" onchange="this.form.submit()" aria-label="Ersatz vorhanden" style="border:1px solid var(--line);border-radius:999px;padding:6px 12px;font:inherit;background:var(--bg);color:var(--text)"><option value="0" @selected(! $r['replacement'])>nein</option><option value="1" @selected($r['replacement'])>ja</option></select></form></td>
                <td><form method="post" action="{{ route('app.alerts.store') }}">@csrf<input type="hidden" name="radar" value="supplier"><input type="hidden" name="subject" value="{{ $r['id'] }}">
                    <select name="min_level" onchange="this.form.submit()" aria-label="Alarm ab Stufe" style="border:1px solid var(--line);border-radius:999px;padding:6px 12px;font:inherit;background:var(--bg);color:var(--text)"><option value="off">Aus</option>@foreach (\App\Models\LevelAlert::LEVELS as $k => $l)<option value="{{ $k }}" @selected(($alerts[(string) $r['id']] ?? null) === $k)>{{ $l }}</option>@endforeach</select></form></td>
                <td><form method="post" action="{{ route('supplier.delete', $r['id']) }}" onsubmit="return confirm('Lieferant löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">Löschen</button></form></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table></div>
