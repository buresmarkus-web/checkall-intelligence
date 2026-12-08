<?php

namespace App\Filament\Pages;

use BackedEnum;

class EnergieUebersicht extends RadarUebersicht
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationLabel = 'Übersicht';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Energie';

    protected static ?string $slug = 'energie';

    public function radarKey(): string
    {
        return 'energy';
    }
}
