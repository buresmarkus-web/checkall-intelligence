@php
    // Verlauf des Lage-Werts (0–100); Tage ohne Wert bleiben Lücken. Weniger als 2 Werte: kein Verlauf.
    $vals = array_values($series ?? []);
    $n = count($vals);
    $pts = [];
    foreach ($vals as $i => $v) {
        if ($v !== null) { $pts[] = [round($n > 1 ? $i / ($n - 1) * 100 : 0, 1), round(28 - min(100, max(0, $v)) / 100 * 26, 1)]; }
    }
@endphp
@if (count($pts) >= 2)
    <svg class="spark" viewBox="-2 -2 104 32" preserveAspectRatio="none" role="img" aria-label="Verlauf Lage-Wert, {{ $n }} Tage">
        <polyline points="{{ implode(' ', array_map(fn ($p) => $p[0].','.$p[1], $pts)) }}" fill="none" stroke="#0071E3" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
        <circle cx="{{ end($pts)[0] }}" cy="{{ end($pts)[1] }}" r="2.6" fill="#0071E3"/>
    </svg>
@else
    <span class="note">kein Verlauf</span>
@endif
