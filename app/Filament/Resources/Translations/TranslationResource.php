<?php

namespace App\Filament\Resources\Translations;

use App\Filament\Resources\Translations\Pages\ListTranslations;
use App\Models\Translation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Übersetzungen prüfen und korrigieren: korrigierte Einträge gelten dauerhaft und werden nie überschrieben. {1}, {2} sind Zahlen-Platzhalter und müssen stehen bleiben. */
class TranslationResource extends Resource
{
    protected static ?string $model = Translation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static ?string $navigationLabel = 'Übersetzungen (Englisch)';

    protected static ?string $modelLabel = 'Übersetzung';

    protected static ?string $pluralModelLabel = 'Übersetzungen';

    protected static ?int $navigationSort = 6;

    protected static string|\UnitEnum|null $navigationGroup = 'Plattform';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('de')->label('Deutsch (Original)')->disabled()->rows(3),
            Textarea::make('en')->label('Englisch')->required()->rows(3)
                ->helperText('{1}, {2} … stehen für Zahlen und müssen im Text bleiben.')
                ->rules([fn (\Filament\Schemas\Components\Utilities\Get $get) => function (string $attr, $value, \Closure $fail) use ($get) {
                    preg_match_all('/\{\d+\}/', (string) $get('de'), $a);
                    preg_match_all('/\{\d+\}/', (string) $value, $b);
                    sort($a[0]);
                    sort($b[0]);
                    if ($a[0] !== $b[0]) {
                        $fail('Die Platzhalter ({1}, {2} …) müssen genauso vorkommen wie im deutschen Text.');
                    }
                }]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => Translation::query()->latest('updated_at'))
            ->columns([
                TextColumn::make('de')->label('Deutsch')->searchable()->wrap()->limit(160),
                TextColumn::make('en')->label('Englisch')->searchable()->wrap()->limit(160),
                IconColumn::make('manual')->label('Korrigiert')->boolean(),
                TextColumn::make('updated_at')->label('Stand')->dateTime('d.m.Y H:i')->timezone('Europe/Vienna'),
            ])
            ->filters([TernaryFilter::make('manual')->label('Korrigiert')])
            ->recordActions([EditAction::make()->label('Korrigieren')->mutateDataUsing(fn (array $data) => $data + ['manual' => true])])
            ->defaultPaginationPageOption(25);
    }

    public static function getPages(): array
    {
        return ['index' => ListTranslations::route('/')];
    }
}
