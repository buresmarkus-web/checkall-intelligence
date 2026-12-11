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
                $level = $this->level($a->radar, $a->subject, $market, $user->id);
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

    public function level(string $radar, string $subject, string $market, ?int $userId = null): ?string
    {
        return match ($radar) {
            'energy' => EnergyScore::where('market', $market)->where('carrier', $subject)->orderByDesc('calculated_at')->value('level'),
            'commodity' => CommodityScore::where('market', $market)->where('commodity', $subject)->orderByDesc('calculated_at')->value('level'),
            'fresh' => ($p = Product::where('key', $subject)->first())
                ? Score::withoutGlobalScopes()->where('market', $market)->where('product_id', $p->id)->orderByDesc('calculated_at')->value('level') : null,
            'logistics' => $this->logisticsLevel($subject, $market, $userId),
            'supplier' => $userId ? collect(app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class)->forUser($userId))->firstWhere('id', (int) $subject)['level'] ?? null : null,
            default => null,
        };
    }

    /** Verkehrsträger: zuletzt gespeicherte Lage; eigene Strecke („route:ID“): live aus Verkehrsträger + Knoten (nur der Besitzer). */
    private function logisticsLevel(string $subject, string $market, ?int $userId): ?string
    {
        if (str_starts_with($subject, 'route:')) {
            $r = $userId ? \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $userId)->find((int) substr($subject, 6)) : null;

            if (! $r) {
                return null;
            }
            $assessor = app(\App\Modules\LogisticsRadar\Services\LogisticsRouteAssessor::class);

            return $assessor->one($r, app(\App\Modules\LogisticsRadar\Services\LogisticsAssessment::class)->forMarket($market), app(\App\Modules\LogisticsRadar\Services\LogisticsNodes::class)->all())['level'];
        }

        return \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->where('mode', $subject)->orderByDesc('calculated_at')->value('level');
    }

    /** @return array<string,array<string,string>> Radar => [Schlüssel => Name] aller Einträge, für die ein Alarm möglich ist */
    public static function subjects(?int $userId = null): array
    {
        $suppliers = $userId ? \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $userId)->orderBy('name')->get()->mapWithKeys(fn ($s) => [(string) $s->id => $s->name.' ('.config("supplier.countries.{$s->country}", $s->country).($s->goods || $s->category ? ', '.\App\Modules\SupplierRadar\Services\SupplierCategories::what($s->category, $s->goods) : '').')'])->all() : [];
        $routes = $userId ? \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $userId)->orderBy('id')->get()->mapWithKeys(fn ($r) => ['route:'.$r->id => 'Strecke: '.$r->name])->all() : [];

        return [
            'supplier' => $suppliers,
            'logistics' => collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all() + $routes,
            'fresh' => Product::displayNames(true)->all(),
            'energy' => collect(config('energyradar_methodik.carriers'))->map(fn ($c) => $c['name'])->all(),
            'commodity' => collect(config('commodities.items'))->map(fn ($i) => $i['name'])->all(),
        ];
    }

    private function send(User $user, array $hits, string $market): void
    {
        $names = self::subjects($user->id);
        $details = [];
        foreach ($hits as [$a, $level]) {
            $details[Radars::label($a->radar).': '.($names[$a->radar][$a->subject] ?? $a->subject)] = 'Lage jetzt „'.\App\Modules\FreshRadar\Risk\Labels::LEVEL[$level].'“ (gewählt: ab „'.LevelAlert::LEVELS[$a->min_level].'“)';
        }
        $first = $hits[0][0]->radar;
        $home = ['fresh' => 'app.today', 'energy' => 'energy.today', 'commodity' => 'commodity.today', 'logistics' => 'logistics.today', 'supplier' => 'supplier.today'][$first];
        Mail::to($user->email)->locale($user->locale ?: 'de')->send(new SimpleMail(
            'Lage-Alarm – CHECKALL Intelligence', 'Ihr Lage-Alarm',
            [count($hits) === 1 ? 'Für einen Eintrag hat die Lage Ihre gewählte Stufe erreicht (Markt '.config("markets.markets.$market.name", $market).'):' : 'Für mehrere Einträge hat die Lage Ihre gewählte Stufe erreicht (Markt '.config("markets.markets.$market.name", $market).'):'],
            'Radar öffnen', route($home), null, $details, [], null,
            'Der Alarm kommt einmal je Erreichen der Stufe und erst wieder, wenn die Lage zwischendurch darunter lag. Einstellungen und Abschalten: Konto → Meine Alarme.',
        ));
    }
}
