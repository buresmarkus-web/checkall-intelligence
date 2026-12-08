<?php

namespace App\Filament\Pages;

use BackedEnum;

class RohstoffeUebersicht extends RadarUebersicht
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationLabel = 'Übersicht';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Rohstoffe';

    protected static ?string $slug = 'rohstoffe';

    public function radarKey(): string
    {
        return 'commodity';
    }
}
