<?php

namespace App\Modules\FreshRadar\Services;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Meldet den Administratoren per E-Mail, wenn eine Datenquelle anhaltend ausfällt oder veraltet ist (eine Sammelmail, je Quelle höchstens einmal pro Tag).
 * Ein einzelner Fehlversuch löst nichts aus; fehlende Zugänge (vom Auftraggeber einzutragen) werden nicht gemeldet.
 */
class SourceProblemMailer
{
    /** @return list<array{key:string,name:string,why:string}> aktuell meldepflichtige Quellen */
    public function problems(): array
    {
        $out = [];
        foreach (SourceStatus::all() as $s) {
            $cfg = config("freshradar.sources.{$s->key}");
            if (! $cfg || SourceStatus::keyState($s->key) === 'missing') {
                continue;
            }
            $cadence = (int) ($cfg['cadence_minutes'] ?? 60);
            $h = $s->health();
            $since = $s->last_ok_at ? 'letzter erfolgreicher Abruf '.$s->last_ok_at->timezone('Europe/Vienna')->format('d.m.Y H:i') : 'noch nie erfolgreich abgerufen';
            if ($h === 'stale') {
                $out[] = ['key' => $s->key, 'name' => $cfg['name'] ?? $s->key, 'why' => 'Daten veraltet – '.$since];
            } elseif ($h === 'error' && ($s->last_ok_at === null || $s->last_ok_at->lt(now()->subMinutes((int) ($cfg['alert_after_minutes'] ?? $cadence * 2))))) {
                $err = trim((string) $s->last_error);   // bereits ohne Zugangswerte (Credentials::redact)
                $out[] = ['key' => $s->key, 'name' => $cfg['name'] ?? $s->key, 'why' => 'Abruf schlägt fehl – '.$since.($err !== '' ? ' · Fehler: '.mb_substr($err, 0, 300) : '')];
            }
        }

        return $out;
    }

    /** @return int Anzahl gemeldeter Quellen (0 = keine Mail) */
    public function run(): int
    {
        $new = array_values(array_filter($this->problems(), fn ($p) => Cache::add('srcmail:'.$p['key'], 1, now()->addDay())));
        if ($new === []) {
            return 0;
        }
        $to = User::where('role', 'admin')->where('active', true)->pluck('email')->all();
        if ($to === []) {
            return 0;
        }
        $details = [];
        foreach ($new as $p) {
            $details[$p['name']] = $p['why'];
        }
        try {
            Mail::to($to)->send(new SimpleMail(
                'Datenquelle mit Problem – CHECKALL Intelligence', count($new) === 1 ? 'Eine Datenquelle hat ein Problem' : count($new).' Datenquellen haben ein Problem',
                ['Diese Quellen liefern anhaltend keine aktuellen Daten. Betroffene Zahlen zeigen „Datenlücke“ bzw. ihren Stand – es werden keine Ersatzwerte angezeigt.'],
                'Datenquellen im Admin öffnen', url('/admin/datenquellen'), null, $details, [], null, 'Pro Quelle höchstens eine Meldung pro Tag. Gleiche Quelle nach Behebung: kein Handlungsbedarf, die Meldung endet von selbst.',
            ));
        } catch (\Throwable $e) {
            foreach ($new as $p) {
                Cache::forget('srcmail:'.$p['key']);   // Versand fehlgeschlagen: beim nächsten Lauf erneut versuchen
            }
            report($e);

            return 0;
        }

        return count($new);
    }
}
