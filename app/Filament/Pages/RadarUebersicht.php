<?php

namespace App\Filament\Pages;

use App\Support\RadarStats;
use App\Support\Radars;
use Filament\Pages\Page;

/** Übersicht eines Bereichs (Energie, Rohstoffe): Status, Daten, Lage, KI, Nutzer und offene Punkte – alles auf einen Blick, getrennt je Bereich. */
abstract class RadarUebersicht extends Page
{
    protected string $view = 'filament.pages.radar-uebersicht';

    abstract public function radarKey(): string;

    public function getTitle(): string
    {
        return Radars::label($this->radarKey()).' – Übersicht';
    }

    public function stats(): array
    {
        $r = $this->radarKey();
        $cfg = collect(config('radars'))->firstWhere('key', $r);

        return ['radar' => $r, 'cfg' => $cfg, 'sources' => RadarStats::sources($r), 'ki' => RadarStats::ki($r), 'users' => RadarStats::users($r),
            'levels' => RadarStats::levels($r), 'gaps' => RadarStats::gaps($r), 'check' => $r === 'commodity' ? app(\App\Modules\CommodityRadar\Services\CommodityCrossCheck::class)->results() : [], 'url' => $cfg['home'] ? route($cfg['home']) : null];
    }
}
