@php
    $pts = (array) ($points ?? []);
    $W = 760; $H = 200; $pl = 44; $pb = 26; $pt = 10;
@endphp
@if (count($pts) >= 2)
    @php
        $vals = array_column($pts, 1);
        $min = min(0, min($vals)); $max = max($vals) ?: 1; $span = ($max - $min) ?: 1;
        $t0 = $pts[0][0]; $t1 = end($pts)[0]; $tspan = ($t1 - $t0) ?: 1;
        $x = fn ($t) => round($pl + ($t - $t0) / $tspan * ($W - $pl - 8), 1);
        $y = fn ($v) => round($pt + (1 - ($v - $min) / $span) * ($H - $pt - $pb), 1);
        // Treppenlinie: jeder Stundenwert gilt bis zur nächsten Stunde.
        $path = '';
        foreach ($pts as $i => [$t, $v]) {
            $nx = $pts[$i + 1][0] ?? $t + 3600;
            $path .= ($i === 0 ? 'M' : 'L').$x($t).' '.$y($v).' L'.$x($nx).' '.$y($v).' ';
        }
        $midnight = now('Europe/Vienna')->addDay()->startOfDay()->getTimestamp();
        $nowTs = now()->getTimestamp();
        $ticks = [0, 0.5, 1];
    @endphp
    <svg viewBox="0 0 {{ $W }} {{ $H }}" width="100%" role="img" aria-label="Strompreis Day-Ahead je Stunde" style="max-width:100%;height:auto">
        @foreach ($ticks as $tk)
            @php($v = $min + $span * $tk)
            <line x1="{{ $pl }}" x2="{{ $W - 8 }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="#E3E3E8"/>
            <text x="{{ $pl - 6 }}" y="{{ $y($v) + 4 }}" text-anchor="end" font-size="11" fill="#6E6E73">{{ number_format($v, 0, ',', '.') }}</text>
        @endforeach
        @if ($midnight > $t0 && $midnight < $t1)
            <line x1="{{ $x($midnight) }}" x2="{{ $x($midnight) }}" y1="{{ $pt }}" y2="{{ $H - $pb }}" stroke="#D2D2D7" stroke-dasharray="3 3"/>
            <text x="{{ $x($midnight) + 6 }}" y="{{ $pt + 10 }}" font-size="11" fill="#6E6E73">{{ __('morgen') }}</text>
        @endif
        <path d="{{ $path }}" fill="none" stroke="#0071E3" stroke-width="2" stroke-linejoin="round"/>
        @if ($nowTs > $t0 && $nowTs < $t1)
            <line x1="{{ $x($nowTs) }}" x2="{{ $x($nowTs) }}" y1="{{ $pt }}" y2="{{ $H - $pb }}" stroke="#C0261E" stroke-width="1.4"/>
            <text x="{{ $x($nowTs) + 5 }}" y="{{ $H - $pb - 6 }}" font-size="11" fill="#C0261E">{{ __('jetzt') }}</text>
        @endif
        @foreach ([0, 6, 12, 18] as $hr)
            @foreach ([0, 24] as $off)
                @php($tt = now('Europe/Vienna')->startOfDay()->addHours($hr + $off)->getTimestamp())
                @if ($tt >= $t0 && $tt <= $t1)<text x="{{ $x($tt) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#6E6E73">{{ sprintf('%02d', $hr) }}</text>@endif
            @endforeach
        @endforeach
    </svg>
    <p class="note" style="margin:6px 0 0">€/MWh, Stundenmittel (Wiener Zeit){{ ($tomorrow ?? false) ? '' : ' · die Preise für morgen sind noch nicht veröffentlicht' }}.</p>
@else
    <p><strong>{{ __('Datenlücke') }}</strong> {{ __('– für diesen Markt liegt gerade kein Stundenverlauf vor.') }}</p>
@endif
