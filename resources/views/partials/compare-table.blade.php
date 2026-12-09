{{-- Märkte nebeneinander: $rows [name, key, cells[markt => Ergebnis|null]], $markets, optional $link (Funktion Eintrag → URL) --}}
@php($cfg = config('markets.markets'))
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>{{ $first }}</th>@foreach ($markets as $m)<th>{{ $cfg[$m]['flag'] ?? '' }} {{ $cfg[$m]['name'] }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr>
            <td><strong>@if (! empty($modeIcons))@include('logistics.partials.mode-icon', ['mode' => $r['key']])@endif @if (isset($link))<a href="{{ $link($r) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</strong></td>
            @foreach ($markets as $m)
                @php($c = $r['cells'][$m] ?? null)
                <td>@if ($c)@include('partials.level-chip', ['level' => $c['level']])
                        <span class="note">{{ \App\Modules\FreshRadar\Risk\Labels::URGENCY[$c['urgency']] }}</span>
                        @if (! empty($c['vulnerability']) && $c['vulnerability']['level'])<br><span class="note">Anfälligkeit: {{ $c['vulnerability']['label'] }}</span>@endif
                    @else<span class="note">{{ __('Datenlücke') }}</span>@endif</td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table></div>
