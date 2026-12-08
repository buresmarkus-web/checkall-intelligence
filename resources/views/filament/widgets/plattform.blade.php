<x-filament-widgets::widget>
    <x-filament::section heading="Steuerzentrale – alle Radare" description="Jeder Bereich ist getrennt steuerbar. Klick auf den Namen öffnet den Bereich.">
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:1rem;">
            @foreach ($this->cards() as $c)
                @php $gapCfg = config('luecken.status'); @endphp
                <div style="border:1px solid #E8E8ED; border-radius:16px; padding:1rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <a href="{{ $c['url'] }}" style="font-weight:700; font-size:1.1rem;">{{ $c['name'] }}</a>
                        <x-filament::badge :color="$c['status'] === 'available' ? 'success' : 'warning'">{{ $c['status'] === 'available' ? 'Verfügbar' : 'Beta' }}</x-filament::badge>
                    </div>
                    <ul style="list-style:none; padding:0; margin:.75rem 0 0; font-size:.9rem; line-height:1.7;">
                        <li>Datenquellen: <b>{{ $c['sources']['total'] }}</b>
                            <span style="color:#6E6E73">({{ $c['sources']['current'] }} aktuell @if($c['sources']['problem']), <span style="color:#dc2626">{{ $c['sources']['problem'] }} Problem</span> @endif)</span>
                            <a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $c['key']]) }}" style="color:#d97706">›</a></li>
                        <li>KI:
                            @if ($c['ki'])<x-filament::badge :color="$c['ki']['on'] ? 'success' : 'danger'">{{ $c['ki']['on'] ? 'an' : 'aus' }}</x-filament::badge>
                                {{ number_format($c['ki']['spent'], 2, ',', '.') }} € / {{ number_format($c['ki']['budget'], 2, ',', '.') }} € heute
                                <a href="{{ \App\Filament\Pages\KiEinschaetzung::getUrl(['radar' => $c['key']]) }}" style="color:#d97706">›</a>
                            @else <span style="color:#6E6E73">keine</span>@endif</li>
                        <li>Kunden mit Zugang: <b>{{ $c['users'] }}</b></li>
                        <li>Offen:
                            @forelse ($c['gaps'] as $k => $n)<x-filament::badge :color="$gapCfg[$k]['color']">{{ $n }} {{ $gapCfg[$k]['label'] }}</x-filament::badge> @empty <span style="color:#6E6E73">nichts bekannt</span>@endforelse
                            @if ($c['gaps'])<a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $c['key'], 'ansicht' => 'luecken']) }}" style="color:#d97706">›</a>@endif</li>
                    </ul>
                </div>
            @endforeach
        </div>
        <p style="margin:1rem 0 0; color:#6E6E73; font-size:.9rem;">In Planung: {{ implode(', ', $this->planned()) }}. ·
            <a href="{{ \App\Filament\Pages\Datenquellen::getUrl() }}" style="color:#d97706">Alle Datenquellen mit „Genutzt in“ und Matrix ›</a> ·
            <a href="{{ \App\Filament\Pages\KiEinschaetzung::getUrl() }}" style="color:#d97706">KI & Kosten gesamt ›</a></p>
    </x-filament::section>
</x-filament-widgets::widget>
