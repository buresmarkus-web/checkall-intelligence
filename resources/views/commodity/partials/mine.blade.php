@php
    $fmt = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
@endphp
<h2 class="sec">Meine Rohstoffe</h2>
<div class="panel">
@if ($mine['rows'] === [])
    <p style="margin:0">Hier sehen Sie nur, was für Sie zählt. Öffnen Sie einen Rohstoff und wählen Sie „Zu Meine Rohstoffe“; auf Wunsch tragen Sie den <strong>Anteil an Ihren Materialkosten</strong> ein. Dann rechnet das Radar aus, was eine Preisänderung für Ihre Kosten bedeutet, und gewichtet die Handlung danach. <a href="{{ route('commodity.list') }}" style="color:var(--accent)">Rohstoffe ansehen ›</a></p>
@else
    <div class="en-scroll"><table class="en-table">
        <thead><tr><th>Rohstoff</th><th>Lage</th><th>Handlung</th><th class="num">Preis zum Vormonat</th><th class="num">Ihr Kostenanteil</th><th class="num">Wirkung auf Ihre Materialkosten</th><th>Preisalarm (E-Mail)</th></tr></thead>
        <tbody>
        @foreach ($mine['rows'] as $r)
            <tr>
                <td><a href="{{ route('commodity.show', $r['key']) }}" style="color:inherit"><strong>{{ $r['name'] }}</strong></a></td>
                <td>@include('partials.level-chip', ['level' => $r['level']])</td>
                <td>{{ \App\Modules\FreshRadar\Risk\Labels::URGENCY[$r['urgency']] }}</td>
                <td class="num">@include('commodity.partials.chg', ['pct' => $r['m1']])</td>
                <td class="num">{{ $r['share'] !== null ? $fmt($r['share']).' %' : '–' }}</td>
                <td class="num">@if ($r['effect'] !== null)<strong style="color:{{ $r['effect'] > 0.04 ? 'var(--red)' : ($r['effect'] < -0.04 ? 'var(--green)' : 'var(--muted)') }}">{{ $r['effect'] > 0 ? '+' : '' }}{{ number_format($r['effect'], 2, ',', '.') }} %-Punkte</strong>@else<span class="note">–</span>@endif</td>
                <td>@include('commodity.partials.alert-form', ['key' => $r['key'], 'w' => (object) ['alert_pct' => $r['alert_pct'], 'alert_dir' => $r['alert_dir']]])</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @if ($mine['effect_sum'] !== null)
        <p style="margin:12px 0 0">Zusammen rechnerisch <strong>{{ $mine['effect_sum'] > 0 ? '+' : '' }}{{ number_format($mine['effect_sum'], 2, ',', '.') }} %</strong> auf Ihre Materialkosten (Anteile zusammen {{ $fmt($mine['share_sum']) }} %{{ $mine['effect_complete'] ? '' : '; für einzelne Rohstoffe fehlt der Preis (Datenlücke)' }}).</p>
    @endif
    <p class="note" style="margin:8px 0 0"><strong>Preisalarm:</strong> Die Rohstoffpreise sind Monatswerte. Deshalb kommt der Alarm höchstens einmal pro neuem Monatswert (meist zu Monatsbeginn) – nicht täglich. Auswahl speichert sofort; „Alarm aus“ schaltet ihn ab.</p>
    <p class="note" style="margin:8px 0 0">Wirkung = Ihr Kostenanteil × Preisänderung zum Vormonat. Eine einfache Rechnung mit Ihren Angaben, keine Prognose. Die Wichtigkeit für die Handlung ergibt sich aus Ihrem Kostenanteil (ab {{ config('commodityradar_methodik.impact.high_from_pct') }} % hoch, ab {{ config('commodityradar_methodik.impact.mid_from_pct') }} % mittel); ohne Angabe gilt „mittel“.</p>
@endif
</div>
