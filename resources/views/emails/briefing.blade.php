@php
    use App\Modules\FreshRadar\Risk\Labels;
    $d = $data;
    $order = ['critical', 'elevated', 'watch', 'stable', 'unclear'];
    $chip = fn ($lv) => '<span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;background:'.(Labels::LEVEL_COLOR[$lv] ?? '#6E6E73').'1f;color:'.(Labels::LEVEL_COLOR[$lv] ?? '#6E6E73').'">'.(Labels::LEVEL[$lv] ?? $lv).'</span>';
@endphp
<!doctype html>
<html lang="de"><body style="margin:0;padding:28px 12px;background:#F5F5F7;font-family:-apple-system,BlinkMacSystemFont,'SF Pro Text','Helvetica Neue',Arial,sans-serif;color:#1D1D1F">
<div style="max-width:600px;margin:0 auto">
    <div style="padding:0 8px 16px;font-weight:600;font-size:15px"><span style="display:inline-block;width:22px;height:22px;border-radius:6px;background:#0071E3;color:#fff;text-align:center;line-height:22px;font-size:14px;vertical-align:-3px;margin-right:8px">✓</span>CHECKALL Intelligence</div>
    @if ($d['sample'])<div style="background:#FFF4D6;color:#7A5B00;border-radius:16px;padding:10px 16px;font-size:13px;margin:0 0 12px">Beispieldarstellung – die Werte sind Platzhalter zur Freigabe der Gestaltung, keine echten Daten.</div>@endif
    <div style="padding:18px 8px 26px">
        <p style="font-size:14px;font-weight:600;color:#6E6E73;margin:0 0 8px">Kalenderwoche {{ $d['week'] }} · {{ $d['marketName'] }}</p>
        <h1 style="font-size:44px;line-height:1.05;font-weight:700;letter-spacing:-.035em;margin:0">Ihr Wochenbriefing</h1>
    </div>
    <div>

        @if (isset($d['weather']))
            @php($w = $d['weather'])
            <div style="background:#fff;border-radius:28px;padding:28px 28px 20px;margin:0 0 14px">
                <h2 style="font-size:26px;line-height:1.15;font-weight:700;letter-spacing:-.025em;margin:0 0 10px">Wetter und Meldungen der Woche</h2>
                <p style="font-size:15px;margin:0 0 10px;color:#3A3A3C">{{ $w['summary'] ?? $w['gap'] }}</p>
                @if ($w['pins'])
                    <p style="font-size:13px;font-weight:600;margin:12px 0 4px">Markierte Meldungen</p>
                    @foreach ($w['pins'] as $p)
                        @php($pc = ['gelb' => '#F2B400', 'orange' => '#F07F1A', 'rot' => '#D63A2F'][$p['level']])
                        <p style="font-size:14px;line-height:1.45;margin:0 0 8px"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $pc }};margin-right:8px"></span><strong>{{ ['gelb' => 'Hinweis', 'orange' => 'Wichtig', 'rot' => 'Kritisch'][$p['level']] }}:</strong> {{ $p['text'] }} <span style="font-size:12px;color:#6E6E73">· {{ $p['source'] }}</span></p>
                    @endforeach
                @else
                    <p style="font-size:14px;margin:0 0 8px">Keine markierte Meldung (Warnstufe gelb oder höher, Ereignis, auffälliger Seeweg).</p>
                @endif
                <p style="margin:12px 0 14px"><a href="{{ $d['sample'] ? 'https://checkall.at/app/wetter-europa' : route('app.weather.europe') }}" style="color:#0071E3;text-decoration:none;font-size:16px;font-weight:500">Wetterkarte Europa öffnen ›</a>@if ($w['asof']) <span style="font-size:12px;color:#6E6E73">· Stand {{ $w['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</span>@endif</p>
            </div>
        @endif

        @if (! empty($d['ai']))
            <div style="background:#fff;border-radius:28px;padding:28px 28px 20px;margin:0 0 14px">
                <h2 style="font-size:26px;line-height:1.15;font-weight:700;letter-spacing:-.025em;margin:0 0 6px">Das Wichtigste dieser Woche</h2>
                <p style="font-size:13px;color:#6E6E73;margin:0 0 14px">KI-generiert, jede Aussage im Code gegen unsere Daten geprüft – nicht Teil der Bewertung.@if ($d['sample']) Beispieldarstellung.@endif</p>
                @foreach ($d['ai'] as $a)
                    <p style="font-size:16px;line-height:1.45;margin:0 0 12px"><strong>{{ $a['title'] }}</strong><br><span style="color:#3A3A3C">{{ $a['text'] }}</span><br><span style="font-size:12px;color:#6E6E73">{{ \App\Modules\FreshRadar\Ai\AiGroups::radarName($a['radar']) }} · Stand {{ $a['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</span></p>
                @endforeach
            </div>
        @endif

        @foreach ($d['sections'] as $s)
            <div style="background:#fff;border-radius:28px;padding:28px 28px 20px;margin:0 0 14px">
                <h2 style="font-size:26px;line-height:1.15;font-weight:700;letter-spacing:-.025em;margin:0 0 10px">{{ $s['label'] }}</h2>
                <p style="font-size:14px;margin:0 0 10px;color:#6E6E73">
                    @php($parts = [])
                    @foreach ($order as $lv)@if (! empty($s['counts'][$lv]))@php($parts[] = $s['counts'][$lv].' × '.Labels::LEVEL[$lv])@endif @endforeach
                    {{ $parts ? implode(' · ', $parts) : 'Noch keine Berechnung' }}@if ($s['total']) (von {{ $s['total'] }})@endif
                </p>

                @if ($s['top'])
                    <p style="font-size:13px;font-weight:600;margin:12px 0 4px">Das Wichtigste</p>
                    @foreach ($s['top'] as $t)
                        <p style="font-size:15px;line-height:1.45;margin:0 0 8px"><strong>{{ $t['name'] }}</strong> {!! $chip($t['level']) !!}@if (! empty($t['mine'])) <span style="font-size:12px;color:#6E6E73">auf Ihrer Liste</span>@endif<br><span style="font-size:14px;color:#3A3A3C">{{ $t['text'] }}</span></p>
                    @endforeach
                    @if ($s['more'] > 0)<p style="font-size:13px;color:#6E6E73;margin:0 0 8px">… und {{ $s['more'] }} weitere im Radar.</p>@endif
                @else
                    <p style="font-size:15px;margin:8px 0">Keine Auffälligkeit, die Aufmerksamkeit braucht.</p>
                @endif

                @if ($s['changes'])
                    <p style="font-size:13px;font-weight:600;margin:12px 0 4px">Neu seit letzter Woche</p>
                    @foreach ($s['changes'] as $c)<p style="font-size:14px;margin:0 0 4px">{{ $c['name'] }}: von {{ Labels::LEVEL[$c['from']] ?? $c['from'] }} auf <strong>{{ Labels::LEVEL[$c['to']] ?? $c['to'] }}</strong></p>@endforeach
                @endif

                @if (! empty($s['docs']))
                    <p style="font-size:13px;font-weight:600;margin:12px 0 4px">Nachweise Ihrer Lieferanten (Ihre Eingaben)</p>
                    @foreach ($s['docs'] as $c)<p style="font-size:14px;margin:0 0 4px">{{ $c }}</p>@endforeach
                @endif

                @if ($s['chances'])
                    <p style="font-size:13px;font-weight:600;margin:12px 0 4px">Einkaufschancen</p>
                    @foreach ($s['chances'] as $c)<p style="font-size:14px;margin:0 0 4px">{{ $c }}</p>@endforeach
                @endif

                @if ($s['gaps'])<p style="font-size:13px;color:#6E6E73;margin:10px 0 0">{{ $s['gaps'] }} {{ $s['gaps'] === 1 ? 'Eintrag hat' : 'Einträge haben' }} zu wenig Daten („Unklar“) – das ist keine Entwarnung.</p>@endif

                <p style="margin:12px 0 14px"><a href="{{ $d['sample'] ? 'https://checkall.at/app' : route($s['home']) }}" style="color:#0071E3;text-decoration:none;font-size:16px;font-weight:500">{{ $s['label'] }} öffnen ›</a>@if ($s['asof']) <span style="font-size:12px;color:#6E6E73">· Stand {{ $s['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</span>@endif</p>
            </div>
        @endforeach

        <p style="font-size:12px;line-height:1.5;color:#6E6E73;margin:18px 8px 0">
            Jede Zahl mit Quelle und Stand in der Plattform. Fehlt eine Quelle, steht dort „Datenlücke“ – nie ein Ersatzwert. Das Briefing zeigt die Bewertung der Plattform, keine Prognose.
            Wochenbriefing abbestellen: in der Plattform unter „Alarme“.
        </p>
    </div>
    <p style="text-align:center;font-size:12px;line-height:1.5;color:#6E6E73;margin:18px 0 0">CHECKALL Intelligence · checkall.at</p>
</div>
</body></html>
