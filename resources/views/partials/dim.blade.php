@php($share = $d['share'] ?? null)
@php($shareColor = fn ($x) => $x === null ? '#C7C7CC' : ($x >= .75 ? '#C0261E' : ($x >= .5 ? '#C93400' : ($x >= .25 ? '#B38600' : '#248A3D'))))
<div class="dim">
                <div class="top"><b>{{ $d['label'] }}</b>
                    <span style="color:{{ $shareColor($share) }};font-weight:600">{{ $d['score'] === null ? 'Datenlücke' : number_format($d['score'], 1, ',', '.').' von '.$d['max'] }}</span></div>
                <div class="bar"><i style="width:{{ round(($share ?? 0) * 100) }}%;background:{{ $shareColor($share) }}"></i></div>
                @if ($d['text'] !== '')<p>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($d['text']) }}@if ($d['status'] === 'partial') <span class="note">(teilweise belegt)</span>@endif</p>@endif
                @foreach ($d['missing'] ?? [] as $m)@if ($d['status'] !== 'gap')<p class="note" style="margin:2px 0">Fehlt noch: {{ \App\Modules\FreshRadar\Risk\Labels::neutral($m) }}</p>@endif @endforeach
                <div class="src">Quelle: {{ $d['source'] }}{{ ! empty($d['asof']) ? ' · Stand '.$d['asof'] : '' }}</div>
            </div>
