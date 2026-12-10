@extends('layouts.app', ['title' => 'Heute'])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $urgColor = ['now' => '#C0261E', 'high' => '#C93400', 'data' => '#6E6E73', 'watch' => '#B38600', 'normal' => '#248A3D'];
    $kind = ['worse' => ['Schlechter', '#C0261E'], 'urgency' => ['Handlung geändert', '#C93400'], 'data' => ['Datenlage geändert', '#6E6E73'], 'better' => ['Besser', '#248A3D']];
@endphp
@section('content')
<h1 class="page">Heute</h1>
<p class="sub">Was ist neu, was braucht jetzt Aufmerksamkeit – auf einen Blick.</p>
@include('partials.legend')

@if ($rows->isEmpty())
    <div class="panel">Noch keine Berechnung vorhanden.</div>
@else
    <p class="note">Stand {{ $snap['latest']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}
        @if ($snap['ref']) · verglichen mit {{ $snap['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@else · <strong>Vergleich folgt</strong>, sobald eine Berechnung von gestern vorliegt @endif
        · Methodik {{ $rows->first()['r']['methodology'] ?? '–' }}</p>

    <div class="cards">
        @foreach (['critical', 'elevated', 'watch', 'stable', 'unclear'] as $k)
            <a class="card" href="{{ route('app.overview') }}" style="display:block"><b style="color:{{ Labels::LEVEL_COLOR[$k] }}">{{ $counts[$k] ?? 0 }}</b><span>{{ __(Labels::LEVEL[$k]) }}</span></a>
        @endforeach
    </div>

    @include('partials.data-basis', ['b' => $basis])

    <h2 class="sec">Was ist neu seit gestern?</h2>
    @if (! $snap['ref'])
        <div class="panel"><span class="note">Noch kein Vergleichsstand. Die Änderungen erscheinen, sobald es eine Berechnung gibt, die mindestens 20 Stunden zurückliegt.</span></div>
    @elseif ($changes->isEmpty())
        <div class="panel">Keine Sorte hat Stufe oder Handlung gewechselt.</div>
    @else
        <div class="list">
        @foreach ($changes->take(12) as $c)
            @php($p = $c['row']['product'])
            <a class="row today" href="{{ route('app.product', $p->key) }}">
                <div class="who"><b>{{ trim(($p->icon ?? '').' '.$p->name_de) }}</b><small>{{ $p->family }}</small></div>
                <div><span class="chip" style="background:{{ $kind[$c['kind']][1] }}18;color:{{ $kind[$c['kind']][1] }}">{{ $kind[$c['kind']][0] }}</span></div>
                <div class="cell"><b>{{ Labels::LEVEL[$c['from']] ?? $c['from'] }} → {{ Labels::LEVEL[$c['to']] ?? $c['to'] }}</b>
                    @if ($c['urgency_from'] !== $c['urgency_to'])<small>Handlung: {{ Labels::URGENCY[$c['urgency_from']] ?? '–' }} → {{ Labels::URGENCY[$c['urgency_to']] ?? '–' }}</small>@endif</div>
                <div class="cell"><small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($c['row']['r']['headline'] ?? '') }}</small></div>
            </a>
        @endforeach
        </div>
        @if ($changes->count() > 12)<p class="note">… und {{ $changes->count() - 12 }} weitere Änderungen.</p>@endif
    @endif

    <h2 class="sec">Jetzt handeln</h2>
    @if ($act->isEmpty())
        <div class="panel">Keine Sorte mit „Sofort prüfen“ oder „Hohe Aufmerksamkeit“. <a href="{{ route('app.decisions') }}" style="color:var(--accent)">Alle Entscheidungen ›</a></div>
    @else
        <div class="grid">
        @foreach ($act as $x)
            @php($r = $x['r'])
            <a class="item" href="{{ route('app.product', $x['product']->key) }}">
                <h3><span class="dot" style="background:{{ $urgColor[$r['urgency']] }}"></span>{{ trim(($x['product']->icon ?? '').' '.$x['product']->name_de) }}</h3>
                <div>@include('partials.level-chip', ['level' => $r['level'] ?? 'unclear']) <span class="meta">{{ Labels::URGENCY[$r['urgency']] }}</span></div>
                <p>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['headline'] ?? '') }}</p>
            </a>
        @endforeach
        </div>
        <p class="note"><a href="{{ route('app.decisions') }}" style="color:var(--accent)">Alle Entscheidungen nach Rolle ›</a></p>
    @endif

    @if ($mine->isNotEmpty())
        <h2 class="sec">Meine Merkliste</h2>
        <div class="list">
        @foreach ($mine as $x)
            <a class="row" href="{{ route('app.product', $x['product']->key) }}" style="grid-template-columns:minmax(170px,1.1fr) minmax(220px,2fr) auto">
                <div class="who"><b>{{ trim(($x['product']->icon ?? '').' '.$x['product']->name_de) }}</b></div>
                <div class="state">@include('partials.level-chip', ['level' => $x['r']['level'] ?? 'unclear']) @include('partials.trend', ['trend' => $trendSvc->trend($x['product']->id)])<small>{{ $x['r']['headline'] ?? '' }}</small></div>
                <div><span class="chip" style="background:{{ $urgColor[$x['r']['urgency'] ?? 'data'] ?? '#6E6E73' }}18;color:{{ $urgColor[$x['r']['urgency'] ?? 'data'] ?? '#6E6E73' }}">{{ Labels::URGENCY[$x['r']['urgency'] ?? ''] ?? '–' }}</span></div>
            </a>
        @endforeach
        </div>
    @endif
    @if ($openActions > 0)
        <p class="note" style="margin-top:18px">{{ $openActions }} offene Maßnahme(n) · <a href="{{ route('app.actions') }}" style="color:var(--accent)">Maßnahmen ansehen ›</a></p>
    @endif

    <div class="two">
        <div>
            <h2 class="sec">Wetter</h2>
            <div class="panel">
            @forelse ($warnings as $w)
                <p style="margin:0 0 8px"><b>{{ Labels::flag($w['iso']) }} {{ $w['name'] }}</b> – {{ $w['label'] }}
                    <span class="note">{{ $w['kind'] === 'official' ? 'amtlich' : 'Vorhersage, nicht amtlich' }} · {{ count($w['products']) }} Sorten</span></p>
            @empty
                <p style="margin:0">Keine Warnungen in den aktuellen Herkunftsländern (soweit Daten vorliegen).</p>
            @endforelse
                <p class="note" style="margin:8px 0 0"><a href="{{ route('app.weather') }}" style="color:var(--accent)">Wetterkarte ›</a></p>
            </div>
        </div>
        <div>
            <h2 class="sec">Seewege</h2>
            <div class="panel">
            @forelse ($chokepoints as $c)
                <p style="margin:0 0 8px"><b>{{ $c['label'] }}</b> – auffällig: {{ $c['dev28'] === null ? 'Datenlücke' : ($c['dev28'] > 0 ? '+' : '').number_format($c['dev28'], 1, ',', '.').' % gegenüber den 28 Tagen davor' }}</p>
            @empty
                <p style="margin:0">Keine auffälligen Abweichungen (soweit Daten vorliegen).</p>
            @endforelse
                <p class="note" style="margin:8px 0 0">Quelle: IMF PortWatch, ca. 1 Woche Verzug.</p>
            </div>
        </div>
    </div>

    <h2 class="sec">KI-Hinweise <span class="note" style="font-weight:400">(KI-generiert, nicht im Score)</span></h2>
    @if (count($ai) === 0)
        <div class="panel"><span class="note">Keine belegten KI-Hinweise vorhanden.</span> <a href="{{ route('app.ai') }}" style="color:var(--accent)">KI-Einschätzung ›</a></div>
    @else
        <div class="panel">
        @foreach ($ai as $it)
            <p style="margin:0 0 10px"><b>{{ $it['title'] ?? '' }}</b>@if (! empty($it['product']) && isset($names[$it['product']])) <span class="note">· <a href="{{ route('app.product', $it['product']) }}" style="color:var(--accent)">{{ $names[$it['product']] }}</a></span>@endif<br>{{ $it['text'] ?? '' }}<br><span class="note">Stand {{ $it['_at']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</span></p>
        @endforeach
            <p class="note" style="margin:0"><a href="{{ route('app.ai') }}" style="color:var(--accent)">Alle KI-Einschätzungen ›</a></p>
        </div>
    @endif

    @if (($counts['unclear'] ?? 0) > 0 || $staleSources)
        <h2 class="sec">Datenlage</h2>
        <div class="panel">
            @if (($counts['unclear'] ?? 0) > 0)<p style="margin:0 0 6px">{{ $counts['unclear'] }} Sorten sind „Unklar“, weil Daten fehlen – das ist keine Entwarnung.</p>
                @foreach ($why as $label => $w)<p class="note" style="margin:0 0 4px">· {{ $label }}: bei {{ $w['n'] }} dieser Sorten nicht belegt – meist: {{ \App\Modules\FreshRadar\Risk\Labels::neutral($w['top']) }}</p>@endforeach@endif
            @if ($staleSources)<p style="margin:0" class="note">Einzelne Datenquellen liefern zurzeit verzögert oder nicht ({{ count($staleSources) }}). Die betroffenen Aussagen zeigen „Datenlücke“.</p>@endif
        </div>
    @endif
@endif
@endsection
