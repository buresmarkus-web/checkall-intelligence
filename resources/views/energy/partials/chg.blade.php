{{-- Veränderung in %: für Einkäufer ist steigend ungünstig (rot), fallend günstig (grün). null = keine Vergleichsbasis → „–“, nie 0. --}}
@if (($pct ?? null) === null)
    <span class="note">–</span>
@else
    <span style="color:{{ $pct > 0.4 ? 'var(--red)' : ($pct < -0.4 ? 'var(--green)' : 'var(--muted)') }};font-weight:500">{{ $pct > 0 ? '+' : '' }}{{ number_format($pct, 1, ',', '.') }} %</span>@if (! empty($label)) <small class="note">{{ $label }}</small>@endif
@endif
