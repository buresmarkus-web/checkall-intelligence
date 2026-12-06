<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;

/** Methodik: Eigentum des Betreibers, nur im Admin sichtbar. Alle Werte kommen live aus der versionierten Konfiguration. */
class Methodik extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Methodik';

    protected static ?int $navigationSort = 4;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    protected static ?string $slug = 'methodik';

    protected string $view = 'filament.pages.methodik';

    public function getTitle(): string
    {
        return 'Methodik Obst & Gemüse';
    }

    public function cfg(): array
    {
        return config('freshradar_methodik');
    }

    /** @return array<string,array> Quellen mit Rolle (Score / Referenz) */
    public function sources(): array
    {
        return config('freshradar.sources');
    }
}
