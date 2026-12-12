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
use Filament\Forms\Components\CheckboxList;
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
            Select::make('role')->label('Rolle')->options(['user' => 'Benutzer (nur Benutzerseite)', 'admin' => 'Administrator (Benutzerseite und Admin)'])->default('user')->required()->live(),
            CheckboxList::make('radars')->label('Sichtbare Radare')->options(static::radarOptions())->default(['fresh'])->columns(2)
                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('role') !== 'admin')
                ->helperText('Nur angehakte Radare sieht die Person. Radare „in Planung“ schon jetzt anhaken = automatisch freigeschaltet, sobald sie starten. Administratoren sehen immer alle.'),
            CheckboxList::make('markets')->label('Sichtbare Märkte')->options(static::marketOptions())->default(['AT'])->columns(3)
                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('role') !== 'admin')
                ->helperText('Land, für das gerechnet und angezeigt wird (Sortennamen, Entfernungen, Preise). Bei mehreren Märkten erscheint ein Umschalter. Ohne Auswahl: Österreich. Administratoren sehen alle.'),
            CheckboxList::make('briefing_radars')->label('Wochenbriefing per E-Mail für')->options(collect(config('radars'))->whereIn('status', ['available', 'beta'])->mapWithKeys(fn ($r) => [$r['key'] => $r['subtitle']])->all())->columns(3)
                ->helperText('Je Bereich, den die Person als Briefing bekommen soll (nur freigeschaltete Radare zählen). Die Person kann es selbst unter „Alarme“ ändern. Der Versand startet erst nach Ihrer Freigabe.'),
            Select::make('default_market')->label('Startmarkt')->options(static::marketOptions())->default('AT')
                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('role') !== 'admin'),
            Toggle::make('active')->label('Zugang aktiv')->default(true)->helperText('Aus = kann sich nicht mehr anmelden.'),
        ]);
    }

    /** @return array<string,string> Marktschlüssel => Anzeigename */
    public static function marketOptions(): array
    {
        return collect(config('markets.markets'))->mapWithKeys(fn ($m, $k) => [$k => $m['flag'].' '.$m['name']])->all();
    }

    /** @return array<string,string> Schlüssel => Anzeigename für die Checkboxen */
    public static function radarOptions(): array
    {
        return collect(config('radars'))->mapWithKeys(fn ($r) => [$r['key'] => $r['name'].' – '.$r['subtitle'].($r['status'] === 'planned' ? ' (in Planung)' : '')])->all();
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
                TextColumn::make('radars')->label('Radare')->badge()->color('info')
                    ->state(fn (User $r) => $r->isAdmin() ? ['alle'] : collect($r->radars ?? [])->map(fn ($k) => collect(config('radars'))->firstWhere('key', $k)['name'] ?? $k)->all())
                    ->placeholder('keines'),
                TextColumn::make('markets')->label('Märkte')->badge()->color('gray')
                    ->state(fn (User $r) => $r->isAdmin() ? ['alle'] : $r->marketKeys()),
                IconColumn::make('newsletter')->label('Newsletter')->boolean()->state(fn (User $r) => \App\Models\NewsletterSubscriber::isActiveEmail($r->email)),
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
                    ->modalHeading(fn (User $record) => $record->name.' endgültig löschen?')
                    ->modalDescription('Das Konto wird vollständig entfernt: Maßnahmen, Merkliste, die zugehörige Zugangsanfrage (Name, Firma, E-Mail, Interesse), offene Links und Sitzungen. Das lässt sich nicht rückgängig machen.')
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
