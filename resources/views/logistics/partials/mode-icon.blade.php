{{-- Linien-Symbol je Verkehrsträger (24er-Raster, wie SF Symbols). $mode: strasse|schiene|see|binnen|luft, optional $size (px) --}}
@php($s = $size ?? 20)
<svg class="mico" width="{{ $s }}" height="{{ $s }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-4px;margin-right:6px;flex:none">
@switch($mode)
    @case('strasse')<path d="M2.5 6.5h11v9.5h-11zM13.5 9.5h4l3 3v3.5h-7"/><circle cx="7" cy="17.5" r="1.9"/><circle cx="17" cy="17.5" r="1.9"/>@break
    @case('schiene')<rect x="5" y="3" width="14" height="14" rx="3.5"/><path d="M5 11h14M8.5 21l2-4M15.5 21l-2-4"/><circle cx="9" cy="14" r=".5"/><circle cx="15" cy="14" r=".5"/>@break
    @case('see')<path d="M3 16.5l2 3.5h14l2-3.5z"/><path d="M6.5 16.5V10h11v6.5M12 10V5h3.5"/>@break
    @case('binnen')<path d="M2.5 15h19l-2.5 4h-14z"/><path d="M6 15v-4.5h8V15M14 12.5h3.5V15M3 21.5c1.5-1 3-1 4.500 0s3 1 4.500 0 3-1 4.500 0 3 1 4 .5"/>@break
    @case('luft')<path d="M12 2.8c.9 0 1.4.9 1.4 2v4.3l8 4.6v2l-8-2.2v3.9l2.1 1.600V21l-3.500-1-3.500 1v-1.200l2.100-1.600v-3.900l-8 2.200v-2l8-4.600V4.800c0-1.100.5-2 1.400-2z"/>@break
@endswitch
</svg>
