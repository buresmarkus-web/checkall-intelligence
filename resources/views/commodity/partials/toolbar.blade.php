<div class="en-bar">
    <span class="seg"><a href="{{ request()->fullUrlWithQuery(['w' => null]) }}" @class(['on' => ! $usd])>Preise in {{ $profile['currency'] === 'CHF' ? 'CHF' : '€' }}</a><a href="{{ request()->fullUrlWithQuery(['w' => 'usd']) }}" @class(['on' => $usd])>in US-Dollar</a></span>
    <span class="note">Weltmarktpreise gelten für alle Märkte (notiert in US-Dollar). Je Markt unterscheiden sich Währung und später Herkunft und Wichtigkeit.</span>
</div>
