@php
    $c = $this->cfg();
    $L = \App\Modules\FreshRadar\Risk\Labels::class;
    $pct = fn ($v) => number_format($v * 100, 0, ',', '.').' %';
@endphp
<x-filament-panels::page>
    @if ($this->radar === 'fresh')
    <p style="color: var(--gray-500); max-width: 62rem;">
        Interne Dokumentation – nur für Administratoren, nicht für Benutzer sichtbar. Alle Zahlen stammen live aus <code>config/freshradar_methodik.php</code>;
        jede Änderung dort erhöht die Version und wird im CHANGELOG festgehalten. Version <strong>{{ $c['version'] }}</strong> (seit {{ $c['since'] }}).
    </p>

    <x-filament::section heading="Grundidee">
        <ul style="line-height:1.7; padding-left:1.2rem; list-style:disc;">
            <li><strong>Lage</strong> = aktuelle Signale (Wetter, Ereignisse, Preise). <strong>Anfälligkeit</strong> = dauerhafte Eigenschaften (Herkunftskonzentration, Weg, Haltbarkeit). Beides wird getrennt ausgewiesen.</li>
            <li><strong>Datenlücke statt Ersatzwert:</strong> Fehlt eine Quelle, steht „Datenlücke“, nie 0. Bei dünner Basis lautet die Lage „Unklar“ – nie eine Entwarnung.</li>
            <li><strong>KI ist nie Teil des Scores.</strong> Sie erscheint getrennt, nur mit Beleg, mit Tagesbudget.</li>
            <li><strong>Handlung</strong> = Lage × Wichtigkeit. Wichtigkeit ist eine Näherung (Marktgröße, Herkunftskonzentration, Saison, Alternativen), keine Umsatzmessung.</li>
        </ul>
    </x-filament::section>

    <x-filament::section heading="Dimensionen (Punktebudget)">
        <table style="width:100%; border-collapse:collapse;"><thead><tr style="text-align:left;color:#6E6E73"><th>Dimension</th><th>Gruppe</th><th>Obergrenze</th></tr></thead><tbody>
        @foreach ($c['dimensions'] as $k => $d)
            <tr style="border-top:1px solid #E8E8ED"><td>{{ $d['label'] }}</td><td>{{ $d['group'] === 'acute' ? 'Lage (aktuell)' : 'Anfälligkeit (dauerhaft)' }}</td><td>{{ $d['max'] }} Punkte</td></tr>
        @endforeach
        </tbody></table>
        <p style="color:#6E6E73;font-size:.85rem;margin-top:8px">Lage-Wert 0–100 = Punkte der belegten akuten Dimensionen ÷ deren Obergrenzen × 100. Fehlende Dimensionen zählen nicht mit (kein stiller Nullwert).</p>
    </x-filament::section>

    <x-filament::section heading="Lagestufen und Schwellen">
        <ul style="line-height:1.7; padding-left:1.2rem; list-style:disc;">
            <li>Beobachten ab {{ $pct($c['levels']['watch']) }}, Erhöht ab {{ $pct($c['levels']['elevated']) }}, Kritisch ab {{ $pct($c['levels']['critical']) }} der akuten Obergrenzen.</li>
            <li>Einzelnes Signal (nur Wetter/Ereignisse): ab {{ $pct($c['escalation']['watch_share']) }} mindestens Beobachten, ab {{ $pct($c['escalation']['elevated_share']) }} mindestens Erhöht, {{ $c['escalation']['critical_count'] }} Signale ab {{ $pct($c['escalation']['elevated_share']) }} = Kritisch. Preise gelten für alle Sorten gleich und eskalieren nicht allein.</li>
            <li>Dünne Basis (kein Wetter oder weniger als {{ $c['escalation']['min_acute_dimensions'] }} akute Dimensionen) = Unklar, außer ein einzelnes starkes Signal.</li>
            <li>Anfälligkeit hoch ab {{ $pct($c['vulnerability']['high']) }}, mittel ab {{ $pct($c['vulnerability']['medium']) }}. Hohe Anfälligkeit hebt nur „Beobachten“ auf „Erhöht“, nie auf „Kritisch“.</li>
            <li>Datenabdeckung unter {{ $pct($c['coverage']['medium']) }} = nie „Stabil“.</li>
        </ul>
    </x-filament::section>

    <x-filament::section heading="Wichtigkeit (0–100)">
        <p>Gewichte: Marktgröße {{ $pct($c['impact']['weights']['market']) }}, Herkunftskonzentration {{ $pct($c['impact']['weights']['concentration']) }}, Saison {{ $pct($c['impact']['weights']['season']) }}, Ersetzbarkeit {{ $pct($c['impact']['weights']['substitution']) }}.
            Hoch ab {{ $c['impact']['levels']['high'] }}, Mittel ab {{ $c['impact']['levels']['mid'] }}.</p>
    </x-filament::section>

    <x-filament::section heading="Handlung = Lage × Wichtigkeit">
        <table style="width:100%; border-collapse:collapse;"><thead><tr style="text-align:left;color:#6E6E73"><th>Lage</th><th>Wichtigkeit hoch</th><th>mittel</th><th>niedrig</th></tr></thead><tbody>
        @foreach ($c['urgency'] as $lvl => $row)
            <tr style="border-top:1px solid #E8E8ED"><td>{{ $L::LEVEL[$lvl] }}</td>@foreach (['high', 'mid', 'low'] as $i)<td>{{ $L::URGENCY[$row[$i]] }}</td>@endforeach</tr>
        @endforeach
        </tbody></table>
    </x-filament::section>

    <x-filament::section heading="Märkte (AT / DE / CH)" collapsible collapsed>
        <p style="color: var(--gray-500);">Gleiche Methodik und gleiche Schwellen in allen Märkten (Konfiguration <code>config/markets.php</code>). Der Markt bestimmt Bezugsort, Währung, nationale Daten und Sortennamen. Fehlt für einen Markt eine Quelle, steht „Datenlücke“ mit Grund.</p>
        <table style="width:100%; border-collapse:collapse; font-size:.9rem;">
            <thead><tr style="text-align:left; color:var(--gray-500);"><th>Markt</th><th>Bezugsort</th><th>Währung</th><th>Brenner-Regel</th><th>Heimischer Anbau</th><th>Strom</th><th>Nicht verfügbar (Datenlücke)</th></tr></thead>
            <tbody>
            @foreach (config('markets.markets') as $k => $m)
                <tr style="border-top:1px solid #E8E8ED; vertical-align:top;">
                    <td><strong>{{ $m['flag'] }} {{ $k }}</strong> {{ $m['name'] }}</td>
                    <td>{{ $m['origin']['label'] }}</td>
                    <td>{{ $m['currency'] }}</td>
                    <td>{{ $m['brenner'] ? 'ja (Italien-Importe)' : 'nein' }}</td>
                    <td>{{ $m['domestic'] ? ($k === 'AT' ? 'hinterlegt' : 'Entwurf, je Sorte (Datei anbau_markt.json)') : 'nicht hinterlegt (Importware)' }}</td>
                    <td>{{ $m['power']['source'] === 'awattar' ? 'aWATTar' : 'Energy-Charts ('.$m['power']['zone'].')' }}</td>
                    <td>{{ $m['unavailable'] ? collect($m['unavailable'])->except('domestic')->implode(' · ') : '–' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section heading="Weitere Regeln" collapsible collapsed>
        <ul style="line-height:1.7; padding-left:1.2rem; list-style:disc;">
            <li><strong>Preise &amp; Kosten</strong> (Obergrenze {{ $c['dimensions']['prices']['max'] }}): Modus „{{ $c['prices']['mode'] }}“ – nur Anstiege zählen als Risiko; Rückgang ändert den Score nicht. Teile (werden addiert, dann gedeckelt):
                <ul style="list-style:circle; padding-left:1.2rem;">
                    <li>Verbraucherpreise Obst/Gemüse (Jahresrate): bis {{ $c['prices']['hicp_divisor'] * 4 }} % ergibt Rate ÷ {{ $c['prices']['hicp_divisor'] }}, höchstens 4 Punkte; Daten bis {{ $c['prices']['hicp_max_age_months'] }} Monate alt.</li>
                    <li>Wechselkurs der Herkunftswährung (Kostenanstieg in 30 Tagen): @foreach ($c['prices']['fx_steps'] as $th => $pt)ab {{ $th }} % = {{ $pt }} Punkt(e){{ ! $loop->last ? ', ' : '' }}@endforeach.</li>
                    <li>Strompreis AT (Vorschau gegenüber 7 Tage): @foreach ($c['prices']['power_steps'] as $th => $pt)ab {{ $th }} % = {{ $pt }}{{ ! $loop->last ? ', ' : '' }}@endforeach Punkt(e); Gewicht {{ $c['prices']['power_weight']['storable'] }} für Lagerware, {{ $c['prices']['power_weight']['fresh'] }} für Frischware.</li>
                    <li><strong>Dieselpreis AT</strong> (seit 3.3.0; Anstieg gegenüber {{ $c['prices']['diesel_weeks'] }} Wochen davor): @foreach ($c['prices']['diesel_steps'] as $th => $pt)ab {{ $th }} % = {{ $pt }}{{ ! $loop->last ? ', ' : '' }}@endforeach Punkt(e), mal Gewicht {{ $c['prices']['diesel_weight'] }} (wirkt auf alle Sorten gleich); Wochenwert älter als {{ $c['prices']['diesel_max_age_days'] }} Tage = Datenlücke.</li>
                </ul></li>
            <li><strong>Einkaufschancen</strong> (seit 3.2.0, ändern den Score nicht, erscheinen getrennt im Reiter Einkauf): Verbraucherpreise ab {{ $c['prices']['opportunity']['hicp_drop_pct'] }} %, Einkaufskosten der Herkunftswährung ab {{ $c['prices']['opportunity']['fx_cost_drop_pct'] }} % (30 Tage), Strom ab {{ $c['prices']['opportunity']['power_drop_pct'] }} %, Diesel ab {{ $c['prices']['opportunity']['diesel_drop_pct'] }} % ({{ $c['prices']['diesel_weeks'] }} Wochen). Ab {{ $c['prices']['opportunity']['extreme_drop_pct'] }} % bei den Verbraucherpreisen zusätzlich der Hinweis „Ursache prüfen“ (Überangebot, Qualität oder schwache Nachfrage).</li>
            <li><strong>Import:</strong> Herkunftskonzentration (HHI × {{ $c['import']['hhi_factor'] }}) über die letzten {{ $c['import']['window_months'] }} vollständigen Monate; Monat vollständig ab {{ $pct($c['import']['complete_share']) }} der üblichen Partnerzahl (mindestens {{ $c['import']['min_partners'] }}).</li>
            <li><strong>Wetter ohne amtliche Warnung:</strong> Vorhersage (MET Norway), höchstens {{ $c['weather']['forecast']['cap'] }} Punkte, als „nicht amtlich“ gekennzeichnet.</li>
            <li><strong>Qualität:</strong> EPPO +{{ $c['quality']['eppo']['per_pest'] }} je Schädling (max. {{ $c['quality']['eppo']['cap'] }}), RASFF +{{ $c['quality']['rasff']['per_notification'] }} je Meldung (max. {{ $c['quality']['rasff']['cap'] }}).</li>
            <li><strong>Regionen:</strong> Klumpen ab {{ $c['regions']['cluster_min_products'] }} Sorten je Herkunftsland (Startwert).</li>
            <li>Schwellen sind Startwerte und werden nach 4 Wochen Echtdaten neu kalibriert (im CHANGELOG festhalten).</li>
        </ul>
    </x-filament::section>

    <x-filament::section heading="Datenquellen und ihre Rolle" collapsible collapsed>
        <table style="width:100%; border-collapse:collapse;"><thead><tr style="text-align:left;color:#6E6E73"><th>Quelle</th><th>Rolle</th><th>Internetseite</th></tr></thead><tbody>
        @foreach ($this->sources() as $k => $s)
            <tr style="border-top:1px solid #E8E8ED"><td>{{ $s['name'] }}</td><td>{{ ($s['role'] ?? '') === 'score' ? 'Im Score' : 'Referenz' }}</td><td>@if (! empty($s['website']))<a href="{{ $s['website'] }}" target="_blank" rel="noopener noreferrer" style="color:#0071E3">{{ parse_url($s['website'], PHP_URL_HOST) }}</a>@endif</td></tr>
        @endforeach
        </tbody></table>
    </x-filament::section>
    @endif
    @if ($this->radar === 'energy')
    <x-filament::section heading="EnergyRadar – Methodik {{ config('energyradar_methodik.version') }}" description="Seit {{ config('energyradar_methodik.since') }}; alle Werte stehen in config/energyradar_methodik.php und ändern sich nur mit neuer Version (docs/CHANGELOG.md)">
        <p style="font-size:14px">Bewertet: @foreach (config('energyradar_methodik.carriers') as $c){{ $c['name'] }}{{ ! $loop->last ? ', ' : '' }}@endforeach. Stufen ab {{ config('energyradar_methodik.levels.watch') * 100 }} / {{ config('energyradar_methodik.levels.elevated') * 100 }} / {{ config('energyradar_methodik.levels.critical') * 100 }} % der möglichen Punkte; weniger als {{ config('energyradar_methodik.min_dimensions') }} Dimensionen mit Daten = Unklar. Die Erklärung für Kunden: <a href="{{ route('energy.explain') }}" style="color:#d97706">EnergyRadar → So wird bewertet</a>.</p>
    </x-filament::section>
    <x-filament::section heading="Alle Werte der Konfiguration" collapsible>
        @include('filament.pages.partials.config-table', ['rows' => $this->flat('energyradar_methodik')])
    </x-filament::section>
    @endif
    @if ($this->radar === 'commodity')
    <x-filament::section heading="CommodityRadar – Methodik {{ config('commodityradar_methodik.version') }}" description="Seit {{ config('commodityradar_methodik.since') }}; alle Werte stehen in config/commodityradar_methodik.php und ändern sich nur mit neuer Version (docs/CHANGELOG.md)">
        <p style="font-size:14px">Dimensionen: Preis (gemessen an der üblichen Schwankung des Rohstoffs), Schwankung, Währung; Ereignisse sind noch Datenlücke. Die Herkunft der Importe (Konzentration der Lieferländer) wird als Anfälligkeit getrennt von der Lage gezeigt. Stufen ab {{ config('commodityradar_methodik.levels.watch') * 100 }} / {{ config('commodityradar_methodik.levels.elevated') * 100 }} / {{ config('commodityradar_methodik.levels.critical') * 100 }} % der möglichen Punkte; weniger als {{ config('commodityradar_methodik.min_dimensions') }} Dimensionen mit Daten = Unklar. Wichtigkeit ohne Angabe „mittel“, mit „Meine Rohstoffe“ aus dem Kostenanteil. Die Erklärung für Kunden: <a href="{{ route('commodity.explain') }}" style="color:#d97706">Rohstoffe → So wird bewertet</a>.</p>
    </x-filament::section>
    <x-filament::section heading="Alle Werte der Konfiguration" collapsible>
        @include('filament.pages.partials.config-table', ['rows' => $this->flat('commodityradar_methodik')])
    </x-filament::section>
    @endif
    @if ($this->radar === 'commodity')
    <x-filament::section heading="Materialien und Wirtschaftslage – Methodik {{ config('economyradar_methodik.version') }}" description="Seit {{ config('economyradar_methodik.since') }}; alle Werte stehen in config/economyradar_methodik.php (Industriematerialien: Erzeugerpreise; Wirtschaftslage: Konjunktursignale auf der Startseite).">
        @include('filament.pages.partials.config-table', ['rows' => $this->flat('economyradar_methodik')])
    </x-filament::section>
    @endif
    @if ($this->radar === 'logistics')
    <x-filament::section heading="LogisticsRadar – Methodik {{ config('logisticsradar_methodik.version') }}" description="Seit {{ config('logisticsradar_methodik.since') }}; alle Werte stehen in config/logisticsradar_methodik.php und ändern sich nur mit neuer Version und Eintrag im CHANGELOG.">
        <p style="font-size:14px">Verkehrsträger: Straße (Sperrungen, Verkehrsmeldungen, Diesel, Wetterwarnungen), See (Häfen, Engstellen), Binnenschiff (Rhein gegen gleichwertigen Wasserstand, Donau nach Einstufung). Schiene und Luft: Datenlücke. Die Schwellen sind Startwerte und werden mit dem Verlauf überprüft.</p>
    </x-filament::section>
    <x-filament::section heading="Alle Werte der Konfiguration" collapsible>
        @include('filament.pages.partials.config-table', ['rows' => $this->flat('logisticsradar_methodik')])
    </x-filament::section>
    @endif
    @if ($this->radar === 'supplier')
    <x-filament::section heading="SupplierRadar – Methodik {{ config('supplierradar_methodik.version') }}" description="Seit {{ config('supplierradar_methodik.since') }}; alle Werte stehen in config/supplierradar_methodik.php und ändern sich nur mit neuer Version und Eintrag im CHANGELOG.">
        <p style="font-size:14px">Bewertet werden Orte und Länder, nicht Firmen: Naturereignisse und Wetter, Reise- und Sicherheitshinweise, politische Stabilität, EU-Sanktionsprogramme (nur Länderebene). Die Schwellen sind Startwerte und werden mit dem Verlauf überprüft.</p>
    </x-filament::section>
    <x-filament::section heading="Alle Werte der Konfiguration" collapsible>
        @include('filament.pages.partials.config-table', ['rows' => $this->flat('supplierradar_methodik')])
    </x-filament::section>
    @endif
</x-filament-panels::page>
