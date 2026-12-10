<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** Methodik: Eigentum des Betreibers, nur im Admin sichtbar. Alle Werte kommen live aus der versionierten Konfiguration. */
class Methodik extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Methodik';

    protected static ?int $navigationSort = 4;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    protected static ?string $slug = 'methodik';

    protected string $view = 'filament.pages.methodik';

    /** fresh | energy | commodity – jeder Bereich hat seine eigene Methodik (Navigation je Bereich). */
    #[Url(as: 'radar')]
    public string $radar = 'fresh';

    /** Die Navigation steht je Bereich in der Seitenleiste (siehe AdminPanelProvider), nicht als gemeinsamer Eintrag. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function getTitle(): string
    {
        return 'Methodik '.\App\Support\Radars::label($this->radar);
    }

    public function updatedRadar(): void
    {
        if (! in_array($this->radar, ['fresh', 'energy', 'commodity', 'logistics', 'supplier'], true)) {
            $this->radar = 'fresh';
        }
    }

    /** Alle Werte einer Methodik-Konfiguration als flache Liste (Schlüssel mit Punkten → Wert) für die Anzeige. @return list<array{0:string,1:string}> */
    public function flat(string $config): array
    {
        $out = [];
        $walk = function (array $a, string $prefix) use (&$walk, &$out) {
            foreach ($a as $k => $v) {
                $path = $prefix === '' ? (string) $k : $prefix.'.'.$k;
                if (is_array($v) && $v !== [] && ! array_is_list($v)) {
                    $walk($v, $path);
                } else {
                    $out[] = [$path, is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'ja' : 'nein') : (string) $v)];
                }
            }
        };
        $walk((array) config($config), '');

        return $out;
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
