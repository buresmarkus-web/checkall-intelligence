@php($s = $this->stats())
<x-filament-panels::page>
    <x-filament::section heading="Übersetzung ins Englische">
        <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between">
            <div>
                <x-filament::badge :color="$s['enabled'] ? 'success' : 'danger'" size="lg">{{ $s['enabled'] ? 'Automatisch an' : 'Automatisch aus' }}</x-filament::badge>
                <p style="margin:.6rem 0 0;color:var(--gray-500)">Heute {{ number_format($s['spent'], 2, ',', '.') }} € von {{ number_format($s['budget'], 2, ',', '.') }} € Tagesbudget · {{ $s['count'] }} gespeicherte Übersetzungen, davon {{ $s['manual'] }} von Ihnen korrigiert.</p>
                <p style="margin:.4rem 0 0;color:var(--gray-500)">Jeder Text wird nur einmal übersetzt und gespeichert. Ist das Tagesbudget erreicht oder die Übersetzung aus, bleibt ein neuer Text deutsch – nie ein falscher Text. Korrigierte Einträge gelten dauerhaft.</p>
            </div>
            <x-filament::button wire:click="toggle" :color="$s['enabled'] ? 'danger' : 'success'">{{ $s['enabled'] ? 'Ausschalten' : 'Einschalten' }}</x-filament::button>
        </div>
    </x-filament::section>
    {{ $this->table }}
</x-filament-panels::page>
