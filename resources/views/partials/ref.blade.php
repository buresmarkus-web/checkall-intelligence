<div class="dim"><b style="font-size:16px">{{ $ref['title'] }}</b>
    <p>{{ $ref['text'] }}</p>
    <div class="src">Quelle: {{ $ref['source'] }}{{ ! empty($ref['asof']) ? ' · abgerufen '.$ref['asof'] : '' }}@if (! empty($ref['url'])) · <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Internetseite</a>@endif</div>
    @if (! empty($ref['note']))<div class="src">{{ $ref['note'] }}</div>@endif
</div>
