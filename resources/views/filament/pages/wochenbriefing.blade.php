@php($s = $this->stats())
<x-filament-panels::page>
    <x-filament::section heading="Versand">
        <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between">
            <div>
                <x-filament::badge :color="$s['enabled'] ? 'success' : 'danger'" size="lg">{{ $s['enabled'] ? 'Versand eingeschaltet' : 'Versand ausgeschaltet' }}</x-filament::badge>
                <p style="margin:.6rem 0 0;color:var(--gray-500)">Jeden Montag früh geht das Briefing an alle, die es aktiviert haben. Kunden aktivieren es selbst (Seite „Alarme“) – je Bereich. Sie können es auch je Benutzer einstellen: Verwaltung → Benutzer.</p>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <x-filament::button wire:click="toggle" :color="$s['enabled'] ? 'danger' : 'success'">{{ $s['enabled'] ? 'Versand ausschalten' : 'Versand einschalten' }}</x-filament::button>
                <x-filament::button wire:click="sendToMe" color="gray" icon="heroicon-o-paper-airplane">Briefing an mich senden</x-filament::button>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Wer bekommt es?">
        <p style="margin:0 0 .5rem"><strong>{{ $s['recipients'] }}</strong> {{ $s['recipients'] === 1 ? 'Konto' : 'Konten' }} mit mindestens einem Bereich.</p>
        <ul style="margin:0;padding-left:1.2rem">
            @foreach (['fresh', 'energy', 'commodity'] as $r)<li>{{ \App\Support\Radars::label($r) }}: {{ $s['per'][$r] }}</li>@endforeach
        </ul>
        <p style="margin:.6rem 0 0;color:var(--gray-500)">Das Briefing enthält je Bereich nur gemessene Werte und die Bewertung der Plattform (Überblick, Wichtigstes, Veränderungen seit einer Woche, Einkaufschancen, Datenlücken) – keine Prognose.</p>
    </x-filament::section>
</x-filament-panels::page>
