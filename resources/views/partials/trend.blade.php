@php
    $d = $trend['dir'] ?? 'none';
    $map = ['up' => ['↑', '#C0261E'], 'down' => ['↓', '#248A3D'], 'flat' => ['→', '#6E6E73'], 'none' => ['·', '#AEAEB2']];
@endphp
<span class="trend" title="{{ $trend['label'] ?? '' }}" style="color:{{ $map[$d][1] }}">{{ $map[$d][0] }}</span>
