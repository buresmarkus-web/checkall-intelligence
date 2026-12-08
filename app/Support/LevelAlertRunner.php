<?php

namespace App\Support;

use App\Mail\SimpleMail;
use App\Models\LevelAlert;
use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use Illuminate\Support\Facades\Mail;

/**
 * Lage-Alarm: Erreicht die Lage eines Eintrags (im ersten Markt des Kunden) die gewählte Stufe, kommt eine Mail – danach erst wieder,
 * wenn die Lage zwischenzeitlich darunter lag (kein Dauerfeuer). „Unklar“ ändert nichts (keine Entwarnung, kein Alarm).
 */
class LevelAlertRunner
{
    /** @return int Anzahl gesendeter Mails */
    public function run(): int
    {
        $sent = 0;
        foreach (LevelAlert::all()->groupBy('user_id') as $userId => $alerts) {
            $user = User::find($userId);
            if (! $user) {
                continue;
            }
            $market = $user->marketKeys()[0] ?? config('markets.default', 'AT');
            $hits = [];
            foreach ($alerts as $a) {
                if (! $user->canSeeRadar($a->radar)) {
                    continue;
                }
                $level = $this->level($a->radar, $a->subject, $market);
                $rank = LevelAlert::RANK[$level] ?? null;
                if ($rank === null) {
                    continue;   // keine Berechnung oder „Unklar“
                }
                if ($rank >= LevelAlert::RANK[$a->min_level]) {
                    $a->armed && $hits[] = [$a, $level];
                } elseif (! $a->armed) {
                    $a->update(['armed' => true]);   // wieder darunter: scharf für das nächste Mal
                }
            }
            if ($hits === []) {
                continue;
            }
            try {
                $this->send($user, $hits, $market);
                foreach ($hits as [$a]) {
                    $a->update(['armed' => false, 'last_sent_at' => now()]);
                }
                $sent++;
            } catch (\Throwable $e) {
                report($e);   // bleibt scharf: der nächste Lauf versucht es erneut
            }
        }

        return $sent;
    }

    public function level(string $radar, string $subject, string $market): ?string
    {
        return match ($radar) {
            'energy' => EnergyScore::where('market', $market)->where('carrier', $subject)->orderByDesc('calculated_at')->value('level'),
            'commodity' => CommodityScore::where('market', $market)->where('commodity', $subject)->orderByDesc('calculated_at')->value('level'),
            'fresh' => ($p = Product::where('key', $subject)->first())
                ? Score::withoutGlobalScopes()->where('market', $market)->where('product_id', $p->id)->orderByDesc('calculated_at')->value('level') : null,
            default => null,
        };
    }

    /** @return array<string,array<string,string>> Radar => [Schlüssel => Name] aller Einträge, für die ein Alarm möglich ist */
    public static function subjects(): array
    {
        return [
            'fresh' => Product::displayNames(true)->all(),
            'energy' => collect(config('energyradar_methodik.carriers'))->map(fn ($c) => $c['name'])->all(),
            'commodity' => collect(config('commodities.items'))->map(fn ($i) => $i['name'])->all(),
        ];
    }

    private function send(User $user, array $hits, string $market): void
    {
        $names = self::subjects();
        $details = [];
        foreach ($hits as [$a, $level]) {
            $details[Radars::label($a->radar).': '.($names[$a->radar][$a->subject] ?? $a->subject)] = 'Lage jetzt „'.\App\Modules\FreshRadar\Risk\Labels::LEVEL[$level].'“ (gewählt: ab „'.LevelAlert::LEVELS[$a->min_level].'“)';
        }
        $first = $hits[0][0]->radar;
        $home = ['fresh' => 'app.today', 'energy' => 'energy.today', 'commodity' => 'commodity.today'][$first];
        Mail::to($user->email)->locale($user->locale ?: 'de')->send(new SimpleMail(
            'Lage-Alarm – CHECKALL Intelligence', 'Ihr Lage-Alarm',
            [count($hits) === 1 ? 'Für einen Eintrag hat die Lage Ihre gewählte Stufe erreicht (Markt '.config("markets.markets.$market.name", $market).'):' : 'Für mehrere Einträge hat die Lage Ihre gewählte Stufe erreicht (Markt '.config("markets.markets.$market.name", $market).'):'],
            'Radar öffnen', route($home), null, $details, [], null,
            'Der Alarm kommt einmal je Erreichen der Stufe und erst wieder, wenn die Lage zwischendurch darunter lag. Einstellungen und Abschalten: Konto → Meine Alarme.',
        ));
    }
}
