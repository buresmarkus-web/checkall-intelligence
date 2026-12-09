@php
    $pct = $w?->alert_pct !== null ? (int) $w->alert_pct : 0;
    $dir = $w?->alert_dir ?? 'both';
    $sel = 'border:1px solid var(--line);border-radius:999px;padding:7px 12px;font:inherit;background:var(--bg);max-width:100%';
@endphp
<form method="post" action="{{ route('commodity.alert', $key) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">@csrf
    <select name="alert_pct" aria-label="Preisalarm: Schwelle" style="{{ $sel }}" onchange="this.form.submit()">
        <option value="0" @selected($pct === 0)>{{ __('Alarm aus') }}</option>
        @foreach (\App\Modules\CommodityRadar\Services\CommodityAlertRunner::PRESETS as $p)
            <option value="{{ (int) $p }}" @selected($pct === (int) $p)>ab {{ (int) $p }} % Änderung</option>
        @endforeach
    </select>
    <select name="alert_dir" aria-label="Preisalarm: Richtung" style="{{ $sel }}" onchange="this.form.submit()">
        @foreach (\App\Modules\CommodityRadar\Services\CommodityAlertRunner::DIRECTIONS as $k => $label)
            <option value="{{ $k }}" @selected($dir === $k)>{{ $label }}</option>
        @endforeach
    </select>
    <noscript><button class="linkbtn" type="submit">{{ __('Speichern') }}</button></noscript>
</form>
