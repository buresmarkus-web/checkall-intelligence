@php
    use App\Modules\FreshRadar\Risk\Labels;
    $level = $r['level'] ?? 'unclear';
    $color = Labels::LEVEL_COLOR[$level];
    $groups = ['acute' => 'Aktuelle Signale', 'structural' => 'Anfälligkeit (dauerhafte Eigenschaften)'];
@endphp
<div style="display:flex; flex-direction:column; gap:18px;">
    <div style="border-radius:16px; padding:16px 18px; background:{{ $color }}18; border:1px solid {{ $color }}55;">
        <div style="font-size:1.5rem; font-weight:700; color:{{ $color }};">{{ __(Labels::LEVEL[$level]) }}
            @if ($level !== 'unclear' && ($r['score'] ?? null) !== null)<span style="font-size:1rem; font-weight:500;"> · Lage-Wert {{ round($r['score']) }} von 100</span>@endif
        </div>
        <div style="margin-top:4px;">{{ $r['headline'] ?? '' }}</div>
        <div style="margin-top:8px; font-size:.9rem;">
            <strong>Handlung:</strong> {{ Labels::URGENCY[$r['urgency']] ?? '–' }} ·
            <strong>Wichtigkeit:</strong> {{ Labels::IMPACT[$r['impact']['level']] ?? '–' }} ({{ $r['impact']['score'] }}/100, Datenbasis {{ $r['impact']['confidence'] }}) ·
            <strong>Anfälligkeit:</strong> {{ ucfirst($r['vulnerability']['label'] ?? '–') }}
        </div>
        @if (! empty($r['region_note']))
            <div style="margin-top:6px; font-size:.85rem;">ℹ️ {{ $r['region_note'] }}</div>
        @endif
    </div>

    @if (! empty($r['positives']))
        <div>
            <div style="font-weight:600; margin-bottom:6px;">Gute Nachrichten</div>
            <ul style="margin:0; padding-left:1.4rem; line-height:1.6; color:#248A3D; list-style:disc;">
                @foreach ($r['positives'] as $p)<li>{{ $p }}</li>@endforeach
            </ul>
        </div>
    @endif

    @foreach ($groups as $g => $title)
        <div>
            <div style="font-weight:600; margin-bottom:8px;">{{ $title }}</div>
            @foreach (collect($r['dimensions'] ?? [])->where('group', $g) as $d)
                @php $share = $d['share']; @endphp
                <div style="margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; gap:12px;">
                        <span style="font-weight:500;">{{ $d['label'] }}</span>
                        <span style="color:{{ $share === null ? '#6E6E73' : ($share >= .75 ? '#C0261E' : ($share >= .5 ? '#C93400' : ($share >= .25 ? '#B38600' : '#248A3D'))) }};">
                            {{ $d['score'] === null ? 'Datenlücke' : number_format($d['score'], 1, ',', '.').' von '.$d['max'] }}{{ $d['status'] === 'partial' ? ' (teilweise belegt)' : '' }}
                        </span>
                    </div>
                    <div style="height:8px; border-radius:4px; background:#E8E8ED; margin:4px 0;">
                        <div style="height:8px; border-radius:4px; width:{{ round(($share ?? 0) * 100) }}%; background:{{ $share === null ? '#C7C7CC' : ($share >= .75 ? '#C0261E' : ($share >= .5 ? '#C93400' : ($share >= .25 ? '#B38600' : '#248A3D'))) }};"></div>
                    </div>
                    <div style="font-size:.88rem;">{{ $d['text'] }}</div>
                    @foreach ($d['missing'] ?? [] as $m)
                        @if ($d['status'] !== 'gap')<div style="font-size:.8rem; color:#6E6E73;">Fehlt noch: {{ $m }}</div>@endif
                    @endforeach
                    <div style="font-size:.78rem; color:#6E6E73;">Quelle: {{ $d['source'] }}{{ ! empty($d['asof']) ? ' · Stand '.$d['asof'] : '' }}</div>
                </div>
            @endforeach
        </div>
    @endforeach

    @if (! empty($reference))
        <div>
            <div style="font-weight:600; margin-bottom:2px;">Weitere Informationen <span style="font-weight:400; color:#6E6E73; font-size:.85rem;">(Referenz, nicht im Score)</span></div>
            @foreach ($reference as $ref)
                <div style="margin:10px 0; padding:10px 12px; border-radius:12px; background:#F5F5F7;">
                    <div style="font-weight:500;">{{ $ref['title'] }}</div>
                    <div style="font-size:.9rem;">{{ $ref['text'] }}</div>
                    <div style="font-size:.78rem; color:#6E6E73;">Quelle: {{ $ref['source'] }}{{ ! empty($ref['asof']) ? ' · abgerufen '.$ref['asof'] : '' }}
                        @if (! empty($ref['url'])) · <a href="{{ $ref['url'] }}" target="_blank" rel="noopener" style="color:#0071E3;">Internetseite</a>@endif</div>
                    @if (! empty($ref['note']))<div style="font-size:.78rem; color:#6E6E73;">{{ $ref['note'] }}</div>@endif
                </div>
            @endforeach
        </div>
    @endif

    <div style="font-size:.78rem; color:#6E6E73;">
        Methodik {{ $r['methodology'] ?? '–' }} · berechnet {{ $at?->timezone('Europe/Vienna')->format('d.m.Y H:i') }} ·
        Datenlage {{ $r['coverage_label'] ?? '–' }} ({{ round(($r['coverage'] ?? 0) * 100) }} %).
        {{ $r['impact']['note'] ?? '' }}
        @if (! empty($r['impact']['market_note'])) {{ $r['impact']['market_note'] }}.@endif
    </div>
</div>
