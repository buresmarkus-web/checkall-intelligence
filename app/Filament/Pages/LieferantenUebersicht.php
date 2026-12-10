<?php

namespace App\Filament\Pages;

use BackedEnum;

class LieferantenUebersicht extends RadarUebersicht
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Übersicht';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Lieferanten';

    protected static ?string $slug = 'lieferanten';

    public function radarKey(): string
    {
        return 'supplier';
    }
}
