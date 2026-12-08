<div class="panel en-scroll">
<table class="en-table">
    <thead><tr><th>{{ __('Rohstoff') }}</th><th class="num">{{ __('Preis') }}</th><th class="num">{{ __('Monat') }}</th><th class="num">{{ __('3 Monate') }}</th><th class="num">{{ __('Jahr') }}</th><th>{{ __('Verlauf') }}</th><th>{{ __('Lage') }}</th><th>{{ __('Abhängigkeit') }}</th></tr></thead>
    <tbody>
    @forelse ($items as $i)
        <tr>
            <td><a href="{{ route('commodity.show', $i['key']) }}" style="color:inherit"><strong>{{ $i['name'] }}</strong></a> <span class="note">{{ config('commodities.groups')[$i['group']] }}</span></td>
            @if ($i['gap'])
                <td class="num" colspan="4"><strong style="color:var(--muted)">{{ __('Datenlücke') }}</strong> <span class="note">{{ $i['reason'] }}</span></td><td></td><td></td><td></td>
            @else
                <td class="num">@include('commodity.partials.price', ['i' => $i])</td>
                <td class="num">@include('commodity.partials.chg', ['pct' => $i['m1']])</td>
                <td class="num">@include('commodity.partials.chg', ['pct' => $i['m3']])</td>
                <td class="num">@include('commodity.partials.chg', ['pct' => $i['y1']])</td>
                <td>@include('energy.partials.spark', ['series' => array_slice(array_values($i['series']), -24)])</td>
                <td>@if (isset($lage['items'][$i['key']]))@include('partials.level-chip', ['level' => $lage['items'][$i['key']]['level']])@endif</td>
                <td class="note">@php($vl = $lage['items'][$i['key']]['vulnerability'] ?? null){{ $vl && $vl['level'] ? $vl['label'] : '–' }}</td>
            @endif
        </tr>
    @empty
        <tr><td colspan="8" class="note">{{ __('Nichts gefunden.') }}</td></tr>
    @endforelse
    </tbody>
</table>
<p class="note" style="margin-top:10px">Monatsdurchschnitt. Ein „–“ heißt: keine Vergleichsbasis, nicht „unverändert“. Monat/3 Monate/Jahr vergleichen mit dem jeweiligen Vergleichsmonat.</p>
</div>
