<?php

namespace App\Filament\Pages;

use BackedEnum;

class LogistikUebersicht extends RadarUebersicht
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Übersicht';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Logistik';

    protected static ?string $slug = 'logistik';

    public function radarKey(): string
    {
        return 'logistics';
    }
}
