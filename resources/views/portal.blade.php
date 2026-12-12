<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CHECKALL Intelligence – Global Market &amp; Risk Intelligence Platform</title>
<meta name="description" content="{{ __('CHECKALL Intelligence: Plattform für Markt- und Risikoanalysen mit Radaren für Frischware, Rohstoffe, Energie, Logistik und mehr.') }}">
<link rel="stylesheet" href="{{ asset('css/portal.css') }}">
@include('partials.favicon')
</head>
<body>
@php($radars = collect(config('radars')))
@php($hero = $radars->firstWhere('status', 'available'))
@php($basis = app(\App\Modules\FreshRadar\Services\DataBasis::class)->counts())
@php($obj = app(\App\Modules\FreshRadar\Services\DataBasis::class)->objects())
<header class="nav"><div class="wrap">
    <a class="brand" href="#top"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="{{ __('Hauptnavigation') }}"><a href="#radare">{{ __('Radare') }}</a><a href="#daten">{{ __('Daten') }}</a><a href="#engine">{{ __('AI Engine') }}</a><a href="#zugang">{{ __('Zugang') }}</a><a class="lang" href="{{ route('lang', app()->getLocale() === 'en' ? 'de' : 'en') }}" lang="{{ app()->getLocale() === 'en' ? 'de' : 'en' }}">{{ app()->getLocale() === 'en' ? 'DE' : 'EN' }}</a><a class="pill" href="/anmelden">{{ __('Anmelden') }}</a></nav>
</div></header>

<main id="top">
<section class="hero">
    <p class="eyebrow">Global Market &amp; Risk Intelligence Platform</p>
    <h1>CHECKALL<br>Intelligence</h1>
    <p class="lead">{{ __('Markt- und Risikoanalysen für Österreich, Deutschland und die Schweiz – aus verlässlichen Quellen, transparent bewertet, mit Quelle und Stand.') }}</p>
    <div class="cta"><a class="pill lg" href="#zugang">{{ __('Zugang anfragen') }}</a><a class="link" href="#radare">{{ __('Radare ansehen ›') }}</a></div>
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

<section class="icons" aria-label="{{ __('Radare im Überblick') }}">
    @foreach($radars as $r)<x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="72" />@endforeach
</section>

<section id="radare" class="section">
    <h2>{{ __('Die Radare.') }}</h2>
    <p class="sub">{{ __('Jedes Radar bewertet ein Risikothema mit eigener Methodik auf gemeinsamer Datenbasis.') }}</p>
    <div class="bento">
        @foreach($radars as $r)
            @if($r['status'] === 'available')
            <article class="tile hero-tile">
                <div style="flex:1 1 240px;display:flex;flex-direction:column;justify-content:space-between;gap:24px">
                    <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="72" />
                    <div><span class="state">{{ __('Verfügbar') }}</span><h3>{{ $r['name'] }}</h3><p style="font-size:19px">{{ __($r['subtitle']) }}</p><a class="btn" href="/anmelden">{{ __('Radar öffnen') }}</a></div>
                </div>
            </article>
            @elseif($r['status'] === 'beta')
            <article class="tile">
                <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
                <div><span class="state">{{ __('Beta') }}</span><h3>{{ $r['name'] }}</h3><p>{{ __($r['subtitle']) }}</p><a class="btn" href="/anmelden">{{ __('Radar öffnen') }}</a></div>
            </article>
            @else
            <article class="tile">
                <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
                <div><h3>{{ $r['name'] }}</h3><p>{{ __($r['subtitle']) }}</p><span class="state">{{ __('In Planung') }}</span></div>
            </article>
            @endif
        @endforeach
        <article class="tile dashed"><div></div><div><h3>{{ __('Weitere Kategorien') }}</h3><p style="margin:0">{{ __('Die Plattform wächst um neue Radare.') }}</p></div></article>
    </div>
</section>

<section id="daten" class="section datasec">
    <h2>{{ __('Viele Quellen.') }}<br>{{ __('Eine klare Bewertung.') }}</h2>
    <p class="sub">{{ __('Wetter, Ereignisse, Preise, Importe und Qualität – laufend zusammengeführt und nachvollziehbar gerechnet.') }}</p>
    <div class="databox">
        <div class="datanums">
            <div><b>{{ $basis['connected'] }}</b><span>{{ __('Datenquellen angebunden') }}</span></div>
            <div><b style="color:var(--accent)">{{ $basis['score'] }}</b><span>{{ __('fließen direkt in die Berechnung') }}</span></div>
            <div><b>{{ $basis['reference'] }}</b><span>{{ __('liefern Kontext und Belege') }}</span></div>
        </div>
        <div class="databar" role="img" aria-label="{{ __(':score of :total sources feed into the calculation, :ref serve as reference', ['score' => $basis['score'], 'total' => $basis['connected'], 'ref' => $basis['reference']]) }}">
            <i style="width:{{ $basis['connected'] ? round($basis['score'] / $basis['connected'] * 100, 2) : 0 }}%;background:var(--accent)"></i><i style="flex:1;background:#8FC2F5"></i>
        </div>
        <div class="datalegend"><span><i style="background:var(--accent)"></i>{{ __('In der Berechnung') }}</span><span><i style="background:#8FC2F5"></i>{{ __('Referenz & Beleg') }}</span></div>
    </div>
    <div class="databox objbox">
        <div class="datanums">
            <div><b>{{ $obj['selectable'] }}</b><span>{{ __('Beobachtungsobjekte zur Auswahl') }}</span></div>
            <div><b style="color:var(--accent)">{{ $obj['places'] }}</b><span>{{ __('Messorte liefern die Werte') }}</span></div>
        </div>
        <div class="objchips" aria-label="{{ __('Beobachtungsobjekte') }}">@foreach ($obj['items'] as [$label, $n])<span><b>{{ $n }}</b> {{ __($label) }}</span>@endforeach</div>
        <div class="objchips muted">@foreach ($obj['places_items'] as [$label, $n])<span><b>{{ $n }}</b> {{ __($label) }}</span>@endforeach</div>
        <p class="objnote">{{ __('Sorten, Rohstoffe, Energieträger und Verkehrsträger wählen Sie selbst aus – in Ihrer Merkliste, bei „Meine Rohstoffe“ und für Ihre Alarme.') }}</p>
    </div>
    <div class="steps">
        <div><small>1</small><h3>{{ __('Lage') }}</h3><p>{{ __('Aktuelle Signale aus Wetterwarnungen, globalen Ereignissen sowie Preisen und Kosten – als Wert von 0 bis 100.') }}</p></div>
        <div><small>2</small><h3>{{ __('Anfälligkeit') }}</h3><p>{{ __('Wie verwundbar ist eine Sorte dauerhaft? Importabhängigkeit, Transportweg und Haltbarkeit.') }}</p></div>
        <div><small>3</small><h3>{{ __('Wichtigkeit') }}</h3><p>{{ __('Marktanteil, Herkunftskonzentration, Saison und Ersatzmöglichkeiten bestimmen, was zuerst zählt.') }}</p></div>
        <div><small>4</small><h3>{{ __('Handlung') }}</h3><p>{{ __('Aus Lage und Wichtigkeit entsteht eine klare Empfehlung – von „Normal“ bis „Sofort prüfen“.') }}</p></div>
    </div>
    <p class="promise">{{ __('Keine erfundenen Zahlen. Fehlt ein Wert, steht „Datenlücke“ – nie eine Null, nie eine Schätzung. Die Methodik ist versioniert und offen dokumentiert.') }}</p>
</section>

<section id="engine" class="engine"><div class="wrap">
    <div style="display:flex;justify-content:center;margin-bottom:28px"><x-radar-icon icon="ai" from="#BF8CFF" to="#6E4BDB" :size="88" /></div>
    <p class="kicker">{{ __('Gemeinsamer Kern') }}</p>
    <h2>CHECKALL AI Engine.</h2>
    <p class="lead">{{ __('Datenintegration · Risikobewertung · Einbindung von Prognosen · KI-gestützte Analyse mit Quellenbeleg') }}</p>
    <div class="principles">
        <div><h3>{{ __('Quelle und Stand') }}</h3><p>{{ __('Jede Zahl nennt Quelle, Periode und Abrufdatum. Veraltetes gilt als Lücke.') }}</p></div>
        <div><h3>{{ __('Datenlücke statt Ersatzwert') }}</h3><p>{{ __('Fehlt ein Wert, steht „Datenlücke“ mit Grund. Keine Null, keine Schätzung.') }}</p></div>
        <div><h3>{{ __('KI nur mit Beleg') }}</h3><p>{{ __('Die KI schreibt Texte, rechnet aber nicht im Score. Belege prüft der Code.') }}</p></div>
    </div>
</div></section>

<section id="zugang" class="access"><div class="box">
    <h2>{{ __('Zugang anfragen.') }}</h2>
    <p class="sub">{{ __('Die Radare sind nur nach Anmeldung nutzbar. Konten legt der Administrator an, eine Selbstregistrierung gibt es nicht.') }}</p>
    @if (request()->boolean('angefragt'))
        <p style="font-size:19px;font-weight:600">{{ __('Vielen Dank – Ihre Anfrage ist eingegangen.') }}</p>
        <p class="sub" style="margin-bottom:0">{{ __('Wir prüfen sie und melden uns per E-Mail. Bei Freischaltung legen Sie Ihr Passwort selbst fest.') }}</p>
    @else
    <form action="{{ route('access.request') }}" method="post">
        @csrf
        <input type="hidden" name="ts" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label>{{ __('Name') }}<input type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
        <label>{{ __('Unternehmen') }}<input type="text" name="company" value="{{ old('company') }}" maxlength="160" autocomplete="organization"></label>
        <label>{{ __('E-Mail') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <label>{{ __('Interessiert an') }}<textarea name="interest" rows="3" maxlength="1000">{{ old('interest') }}</textarea></label>
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px"><input type="checkbox" name="consent" value="1" required style="width:auto;margin-top:4px"><span>{{ __('Ich bin einverstanden, dass meine Angaben zur Bearbeitung meiner Anfrage gespeichert werden.') }}</span></label>
        @if ($errors->any())<p style="color:#C0261E;font-size:14px">{{ $errors->first() }}</p>@endif
        <button type="submit">{{ __('Anfrage senden') }}</button>
    </form>
    @endif
</div></section>
@if (\App\Support\Newsletter::publicEnabled())
<section id="newsletter" class="access"><div class="box">
    <h2>{{ __('Newsletter.') }}</h2>
    <p class="sub">{{ __('Neues von CHECKALL Intelligence per E-Mail. Sie bestätigen Ihre Anmeldung per Link und können sich jederzeit mit einem Klick abmelden.') }}</p>
    @if (request()->boolean('newsletter'))
        <p style="font-size:19px;font-weight:600">{{ __('Fast geschafft – bitte E-Mail prüfen.') }}</p>
        <p class="sub" style="margin-bottom:0">{{ __('Wenn die Adresse gültig ist, haben wir Ihnen einen Link zur Bestätigung gesendet. Erst nach dem Klick sind Sie angemeldet.') }}</p>
    @else
    <form action="{{ route('newsletter.store') }}" method="post">
        @csrf
        <input type="hidden" name="ts" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label>{{ __('Name (freiwillig)') }}<input type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name"></label>
        <label>{{ __('E-Mail') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px"><input type="checkbox" name="consent" value="1" required style="width:auto;margin-top:4px"><span>{{ __(config('newsletter.consent_text')) }}</span></label>
        @if ($errors->any())<p style="color:#C0261E;font-size:14px">{{ $errors->first() }}</p>@endif
        <button type="submit">{{ __('Newsletter abonnieren') }}</button>
        <p class="sub" style="font-size:14px;margin:12px 0 0"><a href="{{ route('newsletter.unsubscribe.form') }}" style="color:var(--accent)">{{ __('Newsletter abmelden') }}</a></p>
    </form>
    @endif
</div></section>
@endif
</main>

<footer><div class="wrap"><span>© CHECKALL Intelligence · checkall.at</span><span class="links"><a href="#top">{{ __('Impressum') }}</a><a href="#top">{{ __('Datenschutz') }}</a></span></div></footer>
</body>
</html>
