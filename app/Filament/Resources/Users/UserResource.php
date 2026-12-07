<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Benutzerverwaltung: Konten legt nur der Administrator an (keine Selbstregistrierung). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Benutzer';

    protected static ?string $modelLabel = 'Benutzer';

    protected static ?string $pluralModelLabel = 'Benutzer';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Verwaltung';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('email')->label('E-Mail')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
            TextInput::make('password')->label('Passwort')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->minLength(10)
                ->dehydrated(fn ($state) => filled($state))
                ->helperText('Mindestens 10 Zeichen. Beim Bearbeiten leer lassen, wenn es gleich bleiben soll.'),
            Select::make('role')->label('Rolle')->options(['user' => 'Benutzer (nur Benutzerseite)', 'admin' => 'Administrator (Benutzerseite und Admin)'])->default('user')->required(),
            Toggle::make('active')->label('Zugang aktiv')->default(true)->helperText('Aus = kann sich nicht mehr anmelden.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('email')->label('E-Mail')->searchable(),
                TextColumn::make('role')->label('Rolle')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'admin' ? 'Administrator' : 'Benutzer')
                    ->color(fn ($state) => $state === 'admin' ? 'warning' : 'gray'),
                IconColumn::make('active')->label('Aktiv')->boolean(),
                TextColumn::make('created_at')->label('Angelegt')->dateTime('d.m.Y')->timezone('Europe/Vienna'),
            ])
            ->recordActions([
                EditAction::make(),
                // Datenschutz: alle Maßnahmen einer Person auf Knopfdruck löschen, ohne ihren Inhalt zu sehen (nur die Anzahl wird genannt).
                Action::make('purgeActions')->label('Maßnahmen löschen')->icon('heroicon-o-trash')->color('gray')
                    ->visible(fn (User $record) => \App\Modules\FreshRadar\Models\Action::where('user_id', $record->id)->exists())
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record) => 'Alle Maßnahmen von '.$record->name.' löschen?')
                    ->modalDescription(fn (User $record) => \App\Modules\FreshRadar\Models\Action::where('user_id', $record->id)->count().' Maßnahme(n) werden endgültig gelöscht, auch geteilte. Den Inhalt sehen Sie nicht. Das lässt sich nicht rückgängig machen.')
                    ->action(function (User $record) {
                        $n = \App\Modules\FreshRadar\Models\Action::where('user_id', $record->id)->delete();
                        \Illuminate\Support\Facades\Log::info("Maßnahmen gelöscht: $n von Benutzer {$record->id} durch Administrator ".auth()->id());   // ohne Inhalt
                        Notification::make()->success()->title("$n Maßnahme(n) gelöscht")->send();
                    }),
                DeleteAction::make()->hidden(fn (User $record) => $record->id === auth()->id())
                    ->before(function (DeleteAction $action, User $record) {
                        // Der letzte aktive Administrator darf nie verloren gehen.
                        if ($record->isAdmin() && User::where('role', 'admin')->where('active', true)->count() <= 1) {
                            \Filament\Notifications\Notification::make()->danger()->title('Der letzte Administrator kann nicht gelöscht werden.')->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/'), 'create' => CreateUser::route('/create'), 'edit' => EditUser::route('/{record}/edit')];
    }
}
