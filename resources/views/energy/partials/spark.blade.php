@php
    $s = array_values(array_filter((array) ($series ?? []), 'is_numeric'));
    $w = $w ?? 96; $h = $h ?? 28;
@endphp
@if (count($s) >= 2)
    @php
        $min = min($s); $max = max($s); $span = ($max - $min) ?: 1; $n = count($s);
        $pts = collect($s)->map(fn ($v, $i) => round($i / ($n - 1) * ($w - 2) + 1, 1).','.round($h - 2 - ($v - $min) / $span * ($h - 4), 1))->implode(' ');
    @endphp
    <svg width="{{ $w }}" height="{{ $h }}" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="Verlauf"><polyline points="{{ $pts }}" fill="none" stroke="#0071E3" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></svg>
@else
    <span class="note">–</span>
@endif
