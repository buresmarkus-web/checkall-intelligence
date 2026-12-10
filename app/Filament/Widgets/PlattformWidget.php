<?php

namespace App\Filament\Widgets;

use App\Support\RadarStats;
use App\Support\Radars;
use Filament\Widgets\Widget;

/** Steuerzentrale: alle Radare nebeneinander – Status, Daten, KI, Kunden, offene Punkte. */
class PlattformWidget extends Widget
{
    protected string $view = 'filament.widgets.plattform';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -5;

    protected static bool $isLazy = false;

    /** @return list<array<string,mixed>> */
    public function cards(): array
    {
        $out = [];
        foreach (config('radars') as $r) {
            if ($r['status'] === 'planned') {
                continue;
            }
            $k = $r['key'];
            $page = ['fresh' => \App\Filament\Pages\FreshRadarUebersicht::class, 'energy' => \App\Filament\Pages\EnergieUebersicht::class, 'commodity' => \App\Filament\Pages\RohstoffeUebersicht::class, 'logistics' => \App\Filament\Pages\LogistikUebersicht::class, 'supplier' => \App\Filament\Pages\LieferantenUebersicht::class][$k] ?? null;
            $out[] = ['key' => $k, 'name' => Radars::label($k), 'status' => $r['status'], 'sources' => RadarStats::sources($k), 'ki' => RadarStats::ki($k),
                'users' => RadarStats::users($k), 'gaps' => RadarStats::gaps($k), 'url' => $page ? $page::getUrl() : null];
        }

        return $out;
    }

    public function planned(): array
    {
        return collect(config('radars'))->where('status', 'planned')->pluck('subtitle')->all();
    }
}
