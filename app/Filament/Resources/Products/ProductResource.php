<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Modules\FreshRadar\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Sortenwerte: Bedeutung einer Sorte für das Geschäft (1–5). Leer = automatisch aus Importwert und AT-Ernte. */
class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Sortenwerte';

    protected static ?string $modelLabel = 'Sorte';

    protected static ?string $pluralModelLabel = 'Sortenwerte';

    protected static ?int $navigationSort = 20;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => Product::query()->where('active', true)->orderBy('name_de'))
            ->columns([
                TextColumn::make('name_de')->label('Sorte')->searchable()->description(fn (Product $r) => $r->family),
                SelectColumn::make('weight_override')->label('Sortenwert (1 = gering, 5 = sehr wichtig)')
                    ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])->placeholder('Automatisch')->selectablePlaceholder(true),
                TextColumn::make('effective')->label('Aktuell wirksam')
                    ->state(function (Product $r) {
                        $in = $r->latestScore?->input;
                        $w = is_array($in) ? ($in['market_weight'] ?? null) : null;

                        return $w === null ? 'Datenlücke (neutral gewertet)' : $w.' von 5'.($r->weight_override ? ' (festgelegt)' : ' (automatisch)');
                    })
                    ->description('Gilt ab der nächsten Berechnung.'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/')];
    }
}
