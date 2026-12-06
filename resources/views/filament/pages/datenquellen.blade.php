<x-filament-panels::page>
    <p style="color: var(--gray-500); max-width: 60rem;">
        Alle Datenquellen des FreshRadar. Fehlt eine Quelle oder schlägt ein Abruf fehl, steht hier der Grund –
        in der Auswertung erscheint dann „Datenlücke“, nie ein Ersatzwert. Automatische Abrufe laufen stündlich über GitHub Actions
        (nur fällige Quellen); hier kannst du jede Quelle oder alle sofort anstoßen.
    </p>
    {{ $this->table }}
</x-filament-panels::page>
