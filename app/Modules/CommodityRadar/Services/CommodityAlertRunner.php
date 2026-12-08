<?php

namespace App\Modules\CommodityRadar\Services;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use Illuminate\Support\Facades\Mail;

/**
 * Preisalarm für „Meine Rohstoffe“: Der Kunde stellt je Rohstoff eine Schwelle (Preisänderung zum Vormonat) und eine Richtung ein.
 * Die Preise sind Monatswerte – je Monatswert kommt höchstens eine Mail; liegt ein neuer Monatswert vor, prüft der nächste Lauf erneut.
 */
class CommodityAlertRunner
{
    public const PRESETS = [3.0, 5.0, 10.0];

    public const DIRECTIONS = ['both' => 'Anstieg oder Rückgang', 'up' => 'nur Anstieg', 'down' => 'nur Rückgang'];

    public function __construct(private CommodityBoard $board) {}

    /** @return int Anzahl gesendeter Mails */
    public function run(): int
    {
        $sent = 0;
        $watches = CommodityWatch::whereNotNull('alert_pct')->get()->groupBy('user_id');
        foreach ($watches as $userId => $rows) {
            $user = User::find($userId);
            if (! $user || ! $user->canSeeRadar('commodity')) {
                continue;
            }
            $currency = config('markets.markets.'.($user->marketKeys()[0] ?? 'AT').'.currency', 'EUR');
            $hits = [];
            foreach ($rows as $w) {
                $item = $this->board->one($w->commodity, $currency);
                $hit = $item ? $this->evaluate($item, (float) $w->alert_pct, $w->alert_dir, $w->alert_last_period) : null;
                if ($hit) {
                    $hits[] = [$w, $hit];
                }
            }
            if ($hits === []) {
                continue;
            }
            try {
                $this->send($user, $hits);
                foreach ($hits as [$w, $hit]) {
                    $w->update(['alert_last_period' => $hit['period']]);
                }
                $sent++;
            } catch (\Throwable $e) {
                report($e);   // nicht als „gesendet“ vermerken: der nächste Lauf versucht es erneut
            }
        }

        return $sent;
    }

    /** @return ?array{period:string,pct:float,name:string,value:float,currency:string,per:string} null = kein Alarm (auch bei Datenlücke) */
    public function evaluate(array $item, float $threshold, string $dir, ?string $lastPeriod): ?array
    {
        if ($item['gap'] || $item['m1'] === null || $item['period'] === $lastPeriod) {
            return null;
        }
        $pct = (float) $item['m1'];
        $hit = match ($dir) {
            'up' => $pct >= $threshold,
            'down' => $pct <= -$threshold,
            default => abs($pct) >= $threshold,
        };

        return $hit ? ['period' => $item['period'], 'pct' => $pct, 'name' => $item['name'], 'value' => (float) $item['value'], 'currency' => $item['currency'], 'per' => $item['per']] : null;
    }

    private function send(User $user, array $hits): void
    {
        $fmt = fn (float $v) => number_format($v, 1, ',', '.');
        $details = [];
        foreach ($hits as [$w, $h]) {
            $details[$h['name']] = ($h['pct'] > 0 ? '+' : '').$fmt($h['pct']).' % zum Vormonat ('.$h['period'].'), Preis '.number_format($h['value'], 2, ',', '.').' '.$h['currency'].' je '.$h['per'];
        }
        Mail::to($user->email)->locale($user->locale ?: 'de')->send(new SimpleMail(
            'Preisalarm – CHECKALL Intelligence', 'Ihr Preisalarm',
            [count($hits) === 1 ? 'Für einen Rohstoff auf Ihrer Liste wurde die eingestellte Schwelle erreicht:' : 'Für Rohstoffe auf Ihrer Liste wurde die eingestellte Schwelle erreicht:'],
            'Meine Rohstoffe öffnen', route('commodity.today'), null, $details, [], null,
            'Die Preise sind Monatswerte der Weltbank. Pro Monatswert kommt höchstens eine Mail je Rohstoff; neue Werte erscheinen meist zu Monatsbeginn. Schwellen ändern oder abschalten: unter „Meine Rohstoffe“.',
        ));
    }
}
