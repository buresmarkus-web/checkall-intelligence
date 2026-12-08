@php
    $statusCfg = config('luecken.status');
    $gaps = $this->gaps();
    $openGaps = collect($gaps)->flatten(1)->count();
@endphp
<x-filament-panels::page>
    <p style="color: var(--gray-500); max-width: 60rem;">
        Alle Datenquellen der Plattform. Fehlt eine Quelle oder schlägt ein Abruf fehl, steht hier der Grund –
        in der Auswertung erscheint dann „Datenlücke“, nie ein Ersatzwert. Automatische Abrufe laufen stündlich über GitHub Actions
        (nur fällige Quellen); hier kannst du jede Quelle oder alle sofort anstoßen. Eine Quelle, die mehreren Radaren dient, steht in jedem davon und ist unter „Genutzt in“ verlinkt.
    </p>

    <div style="display:flex; flex-wrap:wrap; gap:.5rem; align-items:center;">
        <x-filament::button size="sm" :color="$this->radar === '' && $this->tab === 'quellen' ? 'primary' : 'gray'" wire:click="$set('radar', ''); $set('tab', 'quellen')">Alle Radare ({{ count(config('freshradar.sources')) }})</x-filament::button>
        @foreach ($this->radars() as $k => $r)
            <x-filament::button size="sm" :color="$this->radar === $k && $this->tab === 'quellen' ? 'primary' : 'gray'" wire:click="$set('radar', '{{ $k }}'); $set('tab', 'quellen')">{{ $r['subtitle'] }} ({{ $this->counts()[$k] }})</x-filament::button>
        @endforeach
        <span style="flex:1"></span>
        <x-filament::button size="sm" :color="$this->tab === 'luecken' ? 'warning' : 'gray'" icon="heroicon-o-exclamation-triangle" wire:click="$set('tab', 'luecken')">Was fehlt noch ({{ $openGaps }})</x-filament::button>
    </div>

    @if ($this->tab === 'luecken')
        <p style="color: var(--gray-500); max-width: 60rem;">
            Bekannte Lücken, ehrlich und von Hand gepflegt – so siehst du, wo noch etwas fehlt und wer am Zug ist.
            @if ($this->radar !== '') Gefiltert auf <strong>{{ \App\Support\Radars::label($this->radar) }}</strong>. @endif
        </p>
        @forelse ($gaps as $radar => $items)
            <x-filament::section :heading="$this->gapRadarLabel($radar).' ('.count($items).')'">
                <div style="display:grid; gap:.75rem;">
                    @foreach ($items as $g)
                        @php($st = $statusCfg[$g['status']])
                        <div style="border:1px solid var(--gray-200); border-radius:.75rem; padding:.75rem 1rem;">
                            <div style="display:flex; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
                                <strong>{{ $g['title'] }}</strong>
                                <x-filament::badge :color="$st['color']">{{ $st['label'] }}</x-filament::badge>
                            </div>
                            <div style="color: var(--gray-600); font-size:.9rem; margin-top:.25rem;">{{ $g['why'] }}</div>
                            <div style="font-size:.9rem; margin-top:.25rem;"><strong>Nächster Schritt:</strong> {{ $g['next'] }}
                                @if (! empty($g['source']))· <a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => \App\Support\Radars::ofSource($g['source'])[0] ?? '']) }}" style="color:#d97706">zur Datenquelle</a>@endif</div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>Keine offenen Punkte bekannt.</x-filament::section>
        @endforelse
    @else
        @if ($this->radar === '')
            <x-filament::section heading="Wo wird welche Quelle genutzt?" collapsible collapsed>
                <div style="overflow-x:auto;">
                    <table style="width:100%; font-size:.85rem; border-collapse:collapse;">
                        <thead><tr style="text-align:left; color:#6E6E73;"><th>Quelle</th>@foreach ($this->radars() as $r)<th style="text-align:center">{{ $r['subtitle'] }}</th>@endforeach</tr></thead>
                        <tbody>
                        @foreach ($this->matrix() as $m)
                            <tr style="border-top:1px solid #E8E8ED;"><td>{{ $m['name'] }}@if (count($m['radars']) > 1) <x-filament::badge size="xs" color="info">geteilt</x-filament::badge>@endif</td>
                                @foreach ($this->radars() as $k => $r)
                                    <td style="text-align:center">@if (in_array($k, $m['radars'], true))<a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $k]) }}" style="color:#16a34a; font-weight:700;">✓</a>@else<span style="color:#d4d4d8">–</span>@endif</td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr style="border-top:2px solid #E8E8ED; font-weight:600;"><td>Quellen je Radar</td>@foreach ($this->radars() as $k => $r)<td style="text-align:center">{{ $this->counts()[$k] }}</td>@endforeach</tr></tfoot>
                    </table>
                </div>
            </x-filament::section>
        @endif
        {{ $this->table }}
    @endif
</x-filament-panels::page>
