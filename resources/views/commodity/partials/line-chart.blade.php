@php
    $keys = array_keys($series);
    $vals = array_values($series);
    $W = 760; $H = 240; $pl = 58; $pb = 28; $pt = 12;
@endphp
@if (count($vals) >= 2)
    @php
        $min = min($vals); $max = max($vals);
        $pad = ($max - $min) * 0.08 ?: max(abs($max) * 0.05, 1);
        $lo = $min - $pad; $hi = $max + $pad; $span = $hi - $lo;
        $n = count($vals);
        $x = fn ($i) => round($pl + $i / ($n - 1) * ($W - $pl - 10), 1);
        $y = fn ($v) => round($pt + (1 - ($v - $lo) / $span) * ($H - $pt - $pb), 1);
        $path = '';
        foreach ($vals as $i => $v) { $path .= ($i === 0 ? 'M' : 'L').$x($i).' '.$y($v).' '; }
        $area = $path.'L'.$x($n - 1).' '.($H - $pb).' L'.$x(0).' '.($H - $pb).' Z';
        $dec = $max >= 1000 ? 0 : ($max >= 10 ? 1 : 2);
        $ticks = [0, 1 / 3, 2 / 3, 1];
        $labelAt = array_unique([0, intdiv($n - 1, 3), intdiv(2 * ($n - 1), 3), $n - 1]);
    @endphp
    <svg viewBox="0 0 {{ $W }} {{ $H }}" width="100%" role="img" aria-label="Preisverlauf" style="max-width:100%;height:auto">
        <defs><linearGradient id="cg" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#0071E3" stop-opacity=".16"/><stop offset="1" stop-color="#0071E3" stop-opacity="0"/></linearGradient></defs>
        @foreach ($ticks as $t)
            @php($v = $lo + $span * $t)
            <line x1="{{ $pl }}" x2="{{ $W - 10 }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="#E3E3E8"/>
            <text x="{{ $pl - 6 }}" y="{{ $y($v) + 4 }}" text-anchor="end" font-size="11" fill="#6E6E73">{{ number_format($v, $dec, ',', '.') }}</text>
        @endforeach
        <path d="{{ $area }}" fill="url(#cg)"/>
        <path d="{{ $path }}" fill="none" stroke="#0071E3" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
        <circle cx="{{ $x($n - 1) }}" cy="{{ $y($vals[$n - 1]) }}" r="4" fill="#0071E3"/>
        @foreach ($labelAt as $i)
            <text x="{{ $x($i) }}" y="{{ $H - 8 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') }}" font-size="11" fill="#6E6E73">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $keys[$i])->locale('de')->translatedFormat('M Y') }}</text>
        @endforeach
    </svg>
@else
    <p><strong>{{ __('Datenlücke') }}</strong> {{ __('– zu wenige Monate für einen Verlauf.') }}</p>
@endif
