@props(['icon', 'from', 'to', 'size' => 64])
<div {{ $attributes->class('squircle') }} style="width:{{ $size }}px;height:{{ $size }}px;border-radius:{{ round($size * 0.22) }}px;background:linear-gradient(180deg,{{ $from }},{{ $to }})">
    <svg aria-hidden="true" width="{{ round($size * 0.55) }}" height="{{ round($size * 0.55) }}" viewBox="0 0 24 24">@include('icons.'.$icon)</svg>
</div>
