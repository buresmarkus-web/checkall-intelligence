@php
    $sym = ['EUR' => '€', 'CHF' => 'CHF', 'USD' => '$'][$i['currency']] ?? $i['currency'];
    $v = $i['value'];
    $dec = $v >= 1000 ? 0 : ($v >= 10 ? 1 : 2);
    $unitText = $i['per'] === 'platte' ? ($i['currency'] === 'EUR' ? '€-Cent' : ($i['currency'] === 'CHF' ? 'Rappen' : 'US-Cent')).'/Platte' : $sym.config('commodities.units')[$i['per']];
@endphp
<b>{{ number_format($v, $dec, ',', '.') }}</b> <small class="note">{{ $unitText }}</small>
