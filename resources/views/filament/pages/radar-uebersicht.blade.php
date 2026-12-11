@php
    $s = $this->stats();
    $L = \App\Modules\FreshRadar\Risk\Labels::class;
    $state = ['available' => ['Verfügbar', 'success'], 'beta' => ['Beta', 'warning'], 'planned' => ['In Planung', 'gray']][$s['cfg']['status']] ?? ['–', 'gray'];
    $gapCfg = config('luecken.status');
@endphp
<x-filament-panels::page>
    <div style="display:flex; flex-wrap:wrap; gap:.75rem; align-items:center;">
        <x-filament::badge :color="$state[1]" size="lg">{{ $state[0] }}</x-filament::badge>
        <span style="color: var(--gray-500);">Sichtbar für {{ $s['users'] }} {{ $s['users'] === 1 ? 'Kunden' : 'Kunden' }} (Administratoren immer). Status und Freischaltung je Kunde: Verwaltung → Benutzer.</span>
        @if ($s['url'])<x-filament::button tag="a" :href="$s['url']" icon="heroicon-o-arrow-top-right-on-square" size="sm" color="gray">Kundenansicht öffnen</x-filament::button>@endif
    </div>

    @if (in_array($this->radarKey(), ['supplier', 'logistics'], true))
        @php($dq = app(\App\Modules\SupplierRadar\Services\DataQuality::class)->totals())
        <x-filament::section heading="Datenqualität der Kunden-Eingaben (nur Zahlen)">
            <p style="margin:0; color: var(--gray-500);">Prüft eingetragene Lieferanten und Strecken auf fehlende oder ungültige Angaben (Land, Warengruppe, Start/Ziel, Stationen). Die Kunden sehen ihre eigenen Hinweise mit Link zum Korrigieren; hier stehen nur Zahlen, keine Namen.</p>
            <div style="display:flex; flex-wrap:wrap; gap:1.5rem; margin-top:.75rem;">
                <div><div style="font-size:1.6rem; font-weight:700;">{{ $dq['users'] }}</div><div style="color: var(--gray-500); font-size:.85rem;">Konten mit Hinweisen</div></div>
                <div><div style="font-size:1.6rem; font-weight:700; color:#C0261E">{{ $dq['fix'] }}</div><div style="color: var(--gray-500); font-size:.85rem;">zu korrigieren</div></div>
                <div><div style="font-size:1.6rem; font-weight:700; color:#B25E00">{{ $dq['hint'] }}</div><div style="color: var(--gray-500); font-size:.85rem;">Hinweise</div></div>
                <div><div style="font-size:1.6rem; font-weight:700;">{{ $dq['suppliers'] }}</div><div style="color: var(--gray-500); font-size:.85rem;">Lieferanten betroffen</div></div>
                <div><div style="font-size:1.6rem; font-weight:700;">{{ $dq['routes'] }}</div><div style="color: var(--gray-500); font-size:.85rem;">Strecken betroffen</div></div>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section heading="Lage jetzt (Startmarkt)">
        @if ($s['levels'] === [])
            <p style="margin:0; color: var(--gray-500);">Noch keine Berechnung vorhanden.</p>
        @else
            <div style="display:flex; flex-wrap:wrap; gap:1.5rem;">
                @foreach (['critical', 'elevated', 'watch', 'stable', 'unclear'] as $k)
                    <div><div style="font-size:1.6rem; font-weight:700; color:{{ $L::LEVEL_COLOR[$k] }}">{{ $s['levels'][$k] ?? 0 }}</div><div style="color: var(--gray-500); font-size:.85rem;">{{ $L::LEVEL[$k] }}</div></div>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <x-filament::section :heading="'Datenquellen ('.$s['sources']['total'].')'">
        <p style="margin:0 0 .5rem; color: var(--gray-500);">{{ $s['sources']['current'] }} aktuell · {{ $s['sources']['problem'] }} mit Problem · {{ $s['sources']['never'] }} noch nie abgerufen.
            <a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $s['radar']]) }}" style="color:#d97706">Alle Details und „Jetzt abrufen“ ›</a></p>
        <table style="width:100%; font-size:.9rem; border-collapse:collapse;">
            <thead><tr style="text-align:left; color:#6E6E73;"><th>Quelle</th><th>Status</th><th>Letzte Aktualisierung</th><th>Auch genutzt in</th></tr></thead>
            <tbody>
            @foreach ($s['sources']['rows'] as $r)
                @php($hc = ['current' => 'success', 'managed' => 'info', 'stale' => 'warning', 'error' => 'danger', 'not_connected' => 'danger', 'never' => 'gray'][$r['health']] ?? 'gray')
                <tr style="border-top:1px solid #E8E8ED;">
                    <td>{{ $r['name'] }}</td>
                    <td><x-filament::badge :color="$hc">{{ ['current' => 'Aktuell', 'managed' => 'KI', 'stale' => 'Veraltet', 'error' => 'Fehler', 'not_connected' => 'Nicht verbunden', 'never' => 'Noch nie'][$r['health']] ?? $r['health'] }}</x-filament::badge></td>
                    <td>{{ $r['last_ok']?->timezone('Europe/Vienna')->format('d.m.Y H:i') ?? 'Datenlücke – noch nie' }}</td>
                    <td>@forelse ($r['shared'] as $k)<a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $k]) }}" style="color:#d97706; margin-right:.5rem;">{{ \App\Support\Radars::label($k) }}</a>@empty <span style="color:#a1a1aa">nur hier</span>@endforelse</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    @if ($s['check'])
        <x-filament::section heading="Gegenprüfung Weltbank ↔ IWF" description="Gleicher Monat, gleiche Einheit (USD je Tonne). Abweichung über 3 % wird markiert. Die Prüfung fließt nicht in die Lage ein.">
            <table style="width:100%; font-size:.9rem; border-collapse:collapse;">
                <thead><tr style="text-align:left; color:#6E6E73;"><th>Rohstoff</th><th>Monat</th><th>Weltbank</th><th>IWF</th><th>Abweichung</th><th>Ergebnis</th></tr></thead>
                <tbody>
                @foreach ($s['check'] as $c)
                    <tr style="border-top:1px solid #E8E8ED;">
                        <td>{{ $c['name'] }}</td><td>{{ $c['period'] ?? '–' }}</td>
                        <td>{{ $c['wb'] !== null ? number_format($c['wb'], 2, ',', '.') : 'Datenlücke' }}</td>
                        <td>{{ $c['imf'] !== null ? number_format($c['imf'], 2, ',', '.') : 'Datenlücke' }}</td>
                        <td>{{ $c['diff_pct'] !== null ? number_format($c['diff_pct'], 1, ',', '.').' %' : '–' }}</td>
                        <td><x-filament::badge :color="['ok' => 'success', 'abweichung' => 'danger', 'luecke' => 'gray'][$c['status']]">{{ ['ok' => 'stimmt überein', 'abweichung' => 'Abweichung', 'luecke' => 'Datenlücke'][$c['status']] }}</x-filament::badge></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </x-filament::section>
    @endif

    @if ($s['ki'])
        <x-filament::section heading="KI">
            <p style="margin:0;"><x-filament::badge :color="$s['ki']['on'] ? 'success' : 'danger'">{{ $s['ki']['on'] ? 'KI an' : 'KI aus' }}</x-filament::badge>
                Heute {{ number_format($s['ki']['spent'], 2, ',', '.') }} € von {{ number_format($s['ki']['budget'], 2, ',', '.') }} €.
                <a href="{{ \App\Filament\Pages\KiEinschaetzung::getUrl(['radar' => $s['radar']]) }}" style="color:#d97706">Ein-/Ausschalten, Läufe und Texte ›</a></p>
        </x-filament::section>
    @endif

    <x-filament::section heading="Methodik">
        <p style="margin:0;">Alle Schwellen und Gewichte dieses Bereichs: <a href="{{ \App\Filament\Pages\Methodik::getUrl(['radar' => $s['radar']]) }}" style="color:#d97706">Methodik ansehen ›</a></p>
    </x-filament::section>

    <x-filament::section heading="Was fehlt noch">
        @if ($s['gaps'] === [])
            <p style="margin:0; color: var(--gray-500);">Keine offenen Punkte bekannt.</p>
        @else
            <p style="margin:0;">@foreach ($s['gaps'] as $k => $n)<x-filament::badge :color="$gapCfg[$k]['color']">{{ $n }} × {{ $gapCfg[$k]['label'] }}</x-filament::badge> @endforeach
                <a href="{{ \App\Filament\Pages\Datenquellen::getUrl(['radar' => $s['radar'], 'ansicht' => 'luecken']) }}" style="color:#d97706">Liste ansehen ›</a></p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
