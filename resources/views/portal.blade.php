<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CHECKALL Intelligence – Global Market &amp; Risk Intelligence Platform</title>
<meta name="description" content="CHECKALL Intelligence: Plattform für Markt- und Risikoanalysen mit Radaren für Frischware, Rohstoffe, Energie, Logistik und mehr.">
<link rel="stylesheet" href="{{ asset('css/portal.css') }}">
@include('partials.favicon')
</head>
<body>
@php($radars = collect(config('radars')))
@php($hero = $radars->firstWhere('status', 'available'))
@php($basis = app(\App\Modules\FreshRadar\Services\DataBasis::class)->counts())
<header class="nav"><div class="wrap">
    <a class="brand" href="#top"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="Hauptnavigation"><a href="#radare">Radare</a><a href="#daten">Daten</a><a href="#engine">AI Engine</a><a href="#zugang">Zugang</a><a class="pill" href="/anmelden">Anmelden</a></nav>
</div></header>

<main id="top">
<section class="hero">
    <p class="eyebrow">Global Market &amp; Risk Intelligence Platform</p>
    <h1>CHECKALL<br>Intelligence</h1>
    <p class="lead">Markt- und Risikoanalysen für Österreich, Deutschland und die Schweiz – aus verlässlichen Quellen, transparent bewertet, mit Quelle und Stand.</p>
    <div class="cta"><a class="pill lg" href="#zugang">Zugang anfragen</a><a class="link" href="#radare">Radare ansehen ›</a></div>
</section>

<section class="radarwrap" aria-hidden="true">
    @php($period = 7)
    @php($blips = [[38, 31, '#30D158'], [92, 22, '#FFD60A'], [141, 38, '#30D158'], [188, 27, '#FF453A'], [236, 35, '#30D158'], [281, 20, '#FFD60A'], [322, 33, '#30D158']])
    <div class="radar" style="--period:{{ $period }}s">
        <div class="r-rings"></div>
        <div class="r-sweep"></div>
        @foreach ($blips as [$deg, $r, $color])
            @php($x = 50 + $r * sin(deg2rad($deg)))
            @php($y = 50 - $r * cos(deg2rad($deg)))
            <i class="r-blip {{ ['#FF453A' => 'is-red', '#FFD60A' => 'is-amber'][$color] ?? 'is-green' }}" style="left:{{ round($x, 2) }}%;top:{{ round($y, 2) }}%;--c:{{ $color }};animation-delay:{{ round($deg / 360 * $period, 2) }}s"></i>
        @endforeach
        <b class="r-core"></b>
    </div>
</section>

<section class="icons" aria-label="Radare im Überblick">
    @foreach($radars as $r)<x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="72" />@endforeach
</section>

<section id="radare" class="section">
    <h2>Die Radare.</h2>
    <p class="sub">Jedes Radar bewertet ein Risikothema mit eigener Methodik auf gemeinsamer Datenbasis.</p>
    <div class="bento">
        @foreach($radars as $r)
            @if($r['status'] === 'available')
            <article class="tile hero-tile">
                <div style="flex:1 1 240px;display:flex;flex-direction:column;justify-content:space-between;gap:24px">
                    <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="72" />
                    <div><span class="state">Verfügbar</span><h3>{{ $r['name'] }}</h3><p style="font-size:19px">{{ $r['subtitle'] }}</p><a class="btn" href="/anmelden">Radar öffnen</a></div>
                </div>
            </article>
            @elseif($r['status'] === 'beta')
            <article class="tile">
                <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
                <div><span class="state">Beta</span><h3>{{ $r['name'] }}</h3><p>{{ $r['subtitle'] }}</p><a class="btn" href="/anmelden">Radar öffnen</a></div>
            </article>
            @else
            <article class="tile">
                <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
                <div><h3>{{ $r['name'] }}</h3><p>{{ $r['subtitle'] }}</p><span class="state">In Planung</span></div>
            </article>
            @endif
        @endforeach
        <article class="tile dashed"><div></div><div><h3>Weitere Kategorien</h3><p style="margin:0">Die Plattform wächst um neue Radare.</p></div></article>
    </div>
</section>

<section id="daten" class="section datasec">
    <h2>Viele Quellen.<br>Eine klare Bewertung.</h2>
    <p class="sub">Wetter, Ereignisse, Preise, Importe und Qualität – laufend zusammengeführt und nachvollziehbar gerechnet.</p>
    <div class="databox">
        <div class="datanums">
            <div><b>{{ $basis['connected'] }}</b><span>Datenquellen angebunden</span></div>
            <div><b style="color:var(--accent)">{{ $basis['score'] }}</b><span>fließen direkt in die Berechnung</span></div>
            <div><b>{{ $basis['reference'] }}</b><span>liefern Kontext und Belege</span></div>
        </div>
        <div class="databar" role="img" aria-label="{{ $basis['score'] }} von {{ $basis['connected'] }} Quellen fließen in die Berechnung, {{ $basis['reference'] }} dienen als Referenz">
            <i style="width:{{ $basis['connected'] ? round($basis['score'] / $basis['connected'] * 100, 2) : 0 }}%;background:var(--accent)"></i><i style="flex:1;background:#8FC2F5"></i>
        </div>
        <div class="datalegend"><span><i style="background:var(--accent)"></i>In der Berechnung</span><span><i style="background:#8FC2F5"></i>Referenz &amp; Beleg</span></div>
    </div>
    <div class="steps">
        <div><small>1</small><h3>Lage</h3><p>Aktuelle Signale aus Wetterwarnungen, globalen Ereignissen sowie Preisen und Kosten – als Wert von 0 bis 100.</p></div>
        <div><small>2</small><h3>Anfälligkeit</h3><p>Wie verwundbar ist eine Sorte dauerhaft? Importabhängigkeit, Transportweg und Haltbarkeit.</p></div>
        <div><small>3</small><h3>Wichtigkeit</h3><p>Marktanteil, Herkunftskonzentration, Saison und Ersatzmöglichkeiten bestimmen, was zuerst zählt.</p></div>
        <div><small>4</small><h3>Handlung</h3><p>Aus Lage und Wichtigkeit entsteht eine klare Empfehlung – von „Normal“ bis „Sofort prüfen“.</p></div>
    </div>
    <p class="promise">Keine erfundenen Zahlen. Fehlt ein Wert, steht „Datenlücke“ – nie eine Null, nie eine Schätzung. Die Methodik ist versioniert und offen dokumentiert.</p>
</section>

<section id="engine" class="engine"><div class="wrap">
    <div style="display:flex;justify-content:center;margin-bottom:28px"><x-radar-icon icon="ai" from="#BF8CFF" to="#6E4BDB" :size="88" /></div>
    <p class="kicker">Gemeinsamer Kern</p>
    <h2>CHECKALL AI Engine.</h2>
    <p class="lead">Datenintegration · Risikobewertung · Einbindung von Prognosen · KI-gestützte Analyse mit Quellenbeleg</p>
    <div class="principles">
        <div><h3>Quelle und Stand</h3><p>Jede Zahl nennt Quelle, Periode und Abrufdatum. Veraltetes gilt als Lücke.</p></div>
        <div><h3>Datenlücke statt Ersatzwert</h3><p>Fehlt ein Wert, steht „Datenlücke“ mit Grund. Keine Null, keine Schätzung.</p></div>
        <div><h3>KI nur mit Beleg</h3><p>Die KI schreibt Texte, rechnet aber nicht im Score. Belege prüft der Code.</p></div>
    </div>
</div></section>

<section id="zugang" class="access"><div class="box">
    <h2>Zugang anfragen.</h2>
    <p class="sub">Die Radare sind nur nach Anmeldung nutzbar. Konten legt der Administrator an, eine Selbstregistrierung gibt es nicht.</p>
    @if (request()->boolean('angefragt'))
        <p style="font-size:19px;font-weight:600">Vielen Dank – Ihre Anfrage ist eingegangen.</p>
        <p class="sub" style="margin-bottom:0">Wir prüfen sie und melden uns per E-Mail. Bei Freischaltung legen Sie Ihr Passwort selbst fest.</p>
    @else
    <form action="{{ route('access.request') }}" method="post">
        @csrf
        <input type="hidden" name="ts" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label>Name<input type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
        <label>Unternehmen<input type="text" name="company" value="{{ old('company') }}" maxlength="160" autocomplete="organization"></label>
        <label>E-Mail<input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <label>Interessiert an<textarea name="interest" rows="3" maxlength="1000">{{ old('interest') }}</textarea></label>
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px"><input type="checkbox" name="consent" value="1" required style="width:auto;margin-top:4px"><span>Ich bin einverstanden, dass meine Angaben zur Bearbeitung meiner Anfrage gespeichert werden.</span></label>
        @if ($errors->any())<p style="color:#C0261E;font-size:14px">{{ $errors->first() }}</p>@endif
        <button type="submit">Anfrage senden</button>
    </form>
    @endif
</div></section>
</main>

<footer><div class="wrap"><span>© CHECKALL Intelligence · checkall.at</span><span class="links"><a href="#top">Impressum</a><a href="#top">Datenschutz</a></span></div></footer>
</body>
</html>
