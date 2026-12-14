@php
    $ex = \App\Modules\SupplierRadar\Services\SupplierExposure::summarize($rows);
    $eur = fn ($v) => \App\Modules\SupplierRadar\Services\SupplierExposure::eur($v);
    $lv = \App\Modules\FreshRadar\Risk\Labels::LEVEL;
@endphp
@if ($ex['with'] > 0)
<h2 class="sec">Einkaufsvolumen nach Lage</h2>
<div class="panel">
    <p style="margin:0 0 6px;font-size:21px;font-weight:600">{{ $eur($ex['at_risk']) }} <span style="font-size:15px;font-weight:400;color:var(--muted)">von {{ $eur($ex['total']) }} Jahreseinkauf liegen bei Lieferanten mit „Kritisch“ oder „Erhöht“@if ($ex['pct'] !== null) ({{ number_format($ex['pct'] * 100, 0, ',', '.') }} %)@endif</span></p>
    <div class="table-wrap"><table>
        <thead><tr><th>Lage</th><th class="num">Jahreseinkauf</th></tr></thead>
        <tbody>@foreach (['critical', 'elevated', 'watch', 'stable', 'unclear'] as $l)@if ($ex['by'][$l] > 0)<tr><td>{{ $lv[$l] }}</td><td class="num">{{ $eur($ex['by'][$l]) }}</td></tr>@endif @endforeach</tbody>
    </table></div>
    @if ($ex['top'])
        <p style="margin:12px 0 4px;font-weight:600">Größte betroffene Lieferanten</p>
        @foreach ($ex['top'] as $t)<p style="margin:0 0 4px"><a class="l" href="{{ route('supplier.show', $t['id']) }}">{{ $t['name'] }}</a> ({{ $t['country_name'] }}) – {{ $eur($t['spend']) }}, {{ $lv[$t['level']] }}</p>@endforeach
    @endif
    <p class="note" style="margin:10px 0 0">Rechnung aus Ihren Angaben zum Jahreseinkauf und der aktuellen Lage – <strong>keine Prognose</strong> eines Ausfalls oder Schadens. @if ($ex['without'] > 0)Für {{ $ex['without'] }} {{ $ex['without'] === 1 ? 'Lieferant' : 'Lieferanten' }} fehlt die Angabe (Datenlücke, nicht mitgerechnet). @endif „Unklar“ ist keine Entwarnung.</p>
</div>
@elseif (count($rows) > 0)
<div class="panel"><span class="note">Tragen Sie bei Ihren Lieferanten den <strong>Jahreseinkauf in Euro</strong> ein (freiwillig, nur für Sie sichtbar) – dann zeigen wir hier, wie viel Einkaufsvolumen bei Lieferanten mit erhöhter Lage liegt.</span></div>
@endif
