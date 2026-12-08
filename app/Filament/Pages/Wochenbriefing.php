<?php

namespace App\Filament\Pages;

use App\Mail\BriefingMail;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\WeeklyBriefing;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Mail;

/** Wochenbriefing: Versand ein-/ausschalten, sehen wer es bekommt, Briefing an sich selbst schicken. Kunden aktivieren es selbst; hier kann der Betreiber es je Benutzer einstellen (Verwaltung → Benutzer). */
class Wochenbriefing extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'Wochenbriefing';

    protected static ?int $navigationSort = 4;

    protected static string|\UnitEnum|null $navigationGroup = 'Plattform';

    protected static ?string $slug = 'wochenbriefing';

    protected string $view = 'filament.pages.wochenbriefing';

    public function stats(): array
    {
        $users = User::where('active', true)->get()->filter(fn ($u) => $u->briefingRadars() !== []);
        $per = [];
        foreach (['fresh', 'energy', 'commodity'] as $r) {
            $per[$r] = $users->filter(fn ($u) => in_array($r, $u->briefingRadars(), true))->count();
        }

        return ['enabled' => PlatformSetting::briefingEnabled(), 'recipients' => $users->count(), 'per' => $per];
    }

    public function toggle(): void
    {
        $on = ! PlatformSetting::briefingEnabled();
        PlatformSetting::put('briefing_enabled', $on ? '1' : '0');
        Notification::make()->title($on ? 'Wochenbriefing-Versand eingeschaltet' : 'Wochenbriefing-Versand ausgeschaltet')
            ->body($on ? 'Kunden, die es aktiviert haben, bekommen es jeden Montag.' : 'Niemand bekommt ein Briefing, bis Sie es wieder einschalten.')->success()->send();
    }

    /** Das echte Briefing (aktuelle Daten) an das eigene Konto schicken – zur Kontrolle. */
    public function sendToMe(): void
    {
        $u = auth()->user();
        $radars = $u->briefingRadars() ?: array_values(array_filter(['fresh', 'energy', 'commodity'], fn ($r) => $u->canSeeRadar($r)));
        try {
            Mail::to($u->email)->locale($u->locale ?: 'de')->send(new BriefingMail(app(WeeklyBriefing::class)->forUser($u, $radars)));
            Notification::make()->title('Briefing gesendet')->body('An Ihr eigenes Konto, mit aktuellen Daten aller Ihrer Bereiche.')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Versand fehlgeschlagen')->body(class_basename($e))->danger()->send();
        }
    }
}
