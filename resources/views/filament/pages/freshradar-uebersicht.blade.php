@php
    $s = $this->summary();
    $labels = \App\Modules\FreshRadar\Risk\Labels::LEVEL;
    $colors = \App\Modules\FreshRadar\Risk\Labels::LEVEL_COLOR;
@endphp
<x-filament-panels::page>
    @if ($s['at'])
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            @foreach ($labels as $key => $label)
                <div style="flex:1; min-width:130px; border-radius:16px; padding:14px 18px; background:{{ $colors[$key] }}18; border:1px solid {{ $colors[$key] }}55;">
                    <div style="font-size:2rem; font-weight:700; color:{{ $colors[$key] }}; line-height:1;">{{ $s['counts'][$key] ?? 0 }}</div>
                    <div style="font-weight:600; color:{{ $colors[$key] }};">{{ $label }}</div>
                </div>
            @endforeach
        </div>
        <p style="color: var(--gray-500); font-size:.85rem;">
            Stand der Berechnung: {{ $s['at'] }} · Methodik {{ $s['methodology'] }} · echte Daten, wo eine Quelle fehlt steht „Datenlücke“ bzw. „Unklar“.
        </p>
    @endif

    <x-filament::section collapsible collapsed heading="So lesen Sie die Übersicht">
        <ul style="line-height:1.7; margin:0; padding-left:1.2rem;">
            <li><strong>Lage jetzt</strong> zeigt, ob es aktuell Signale gibt (Wetterwarnungen, Katastrophen-Ereignisse, Kostendruck): <span style="color:#248A3D">Stabil</span> – <span style="color:#B38600">Beobachten</span> – <span style="color:#C93400">Erhöht</span> – <span style="color:#C0261E">Kritisch</span>. <span style="color:#6E6E73">Unklar</span> heißt: Es fehlen Daten, deshalb gibt es keine Entwarnung.</li>
            <li><strong>Anfälligkeit</strong> ist die dauerhafte Eigenschaft der Ware (wenige Lieferländer, weiter Weg, kurze Haltbarkeit). Eine anfällige Ware kann „Stabil“ sein – sie reagiert aber empfindlicher, wenn ein Signal auftritt.</li>
            <li><strong>Wichtigkeit</strong> ist eine Näherung aus Marktgröße, Herkunftskonzentration, Saison und Alternativen (keine Umsatzmessung).</li>
            <li><strong>Handlung</strong> verbindet Lage und Wichtigkeit: <em>Sofort prüfen</em>, <em>Hohe Aufmerksamkeit</em>, <em>Beobachten</em>, <em>Normal</em>.</li>
        </ul>
    </x-filament::section>

    @php $clim = $this->climate(); @endphp
    @if ($clim['enso'] || $clim['chokepoints'])
        <x-filament::section collapsible collapsed heading="Klima und Seewege (Referenz, nicht im Score)">
            @if ($clim['enso'])
                <p style="margin:0 0 10px;">
                    <strong>El Niño / La Niña (NOAA):</strong>
                    {{ $clim['enso']['phase'] === 'neutral' ? 'neutral' : $clim['enso']['phase'].' '.$clim['enso']['level'] }}
                    (Index {{ number_format($clim['enso']['value'], 2, ',', '.') }}, {{ $clim['enso']['season'] }} {{ $clim['enso']['year'] }}) · abgerufen {{ $clim['enso']['asof'] }}
                </p>
            @endif
            @if ($clim['chokepoints'])
                <table style="width:100%; font-size:.9rem; border-collapse:collapse;">
                    <thead><tr style="text-align:left; color:#6E6E73;"><th>Seeweg</th><th>Durchfahrten/Tag (7 Tage)</th><th>vs. 28 Tage davor</th><th>vs. Vorjahr</th><th>Stand</th></tr></thead>
                    <tbody>
                    @foreach ($clim['chokepoints'] as $c)
                        <tr style="border-top:1px solid #E8E8ED; {{ $c['flag'] ? 'color:#C0261E; font-weight:600;' : '' }}">
                            <td>{{ $c['label'] }}{{ $c['flag'] ? ' ⚠︎ auffällig' : '' }}</td>
                            <td>{{ number_format($c['avg7'], 1, ',', '.') }}</td>
                            <td>{{ $c['dev28'] === null ? 'Datenlücke' : ($c['dev28'] > 0 ? '+' : '').number_format($c['dev28'], 1, ',', '.').' %' }}</td>
                            <td>{{ $c['dev_year'] === null ? 'Datenlücke' : ($c['dev_year'] > 0 ? '+' : '').number_format($c['dev_year'], 1, ',', '.').' %' }}</td>
                            <td>{{ $c['day'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <p style="color:#6E6E73; font-size:.8rem; margin:8px 0 0;">Quelle: IMF PortWatch (Satelliten-AIS, geschätzt, ca. 1 Woche Verzug), nicht Zolldaten.</p>
            @endif
        </x-filament::section>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
