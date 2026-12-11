<?php

namespace App\Modules\SupplierRadar\Services;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\SupplierRadar\Models\SupplierDocument;
use Illuminate\Support\Facades\Mail;

/** Erinnerung an ablaufende Nachweise: je Nachweis und Stufe (60/30/7 Tage, abgelaufen) genau eine Mail an den Besitzer. */
class SupplierDocReminder
{
    /** @return int Anzahl gesendeter Mails */
    public function run(): int
    {
        $today = now('Europe/Vienna')->startOfDay();
        $stages = array_merge(config('supplier.documents.warn_days'), [0]);   // 0 = abgelaufen
        rsort($stages);
        $sent = 0;
        foreach (SupplierDocument::all()->groupBy('user_id') as $userId => $docs) {
            $user = User::find($userId);
            if (! $user || ! $user->canSeeRadar('supplier')) {
                continue;
            }
            $names = \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $userId)->pluck('name', 'id');
            $due = [];
            foreach ($docs as $d) {
                $days = SupplierDocs::status($d->valid_until, $today)['days'];
                $stage = null;
                foreach ($stages as $t) {   // engste erreichte Stufe
                    if ($t === 0 ? $days < 0 : $days <= $t) {
                        $stage = $t;
                    }
                }
                if ($stage !== null && ($d->reminded_stage === null || $stage < $d->reminded_stage) && isset($names[$d->supplier_id])) {
                    $due[] = [$d, $stage, ['supplier' => $names[$d->supplier_id], 'type' => config("supplier.documents.types.{$d->type}", $d->type), 'until' => $d->valid_until->format('d.m.Y')] + SupplierDocs::status($d->valid_until, $today)];
                }
            }
            if ($due === []) {
                continue;
            }
            try {
                $details = [];
                foreach ($due as [$d, , $e]) {
                    $details[$e['supplier'].' – '.$e['type']] = SupplierDocs::sentence($e);
                }
                Mail::to($user->email)->locale($user->locale ?: 'de')->send(new SimpleMail(
                    'Nachweise laufen ab – CHECKALL Intelligence', 'Ihre Lieferanten-Nachweise', ['Bei folgenden Nachweisen Ihrer Lieferanten ist die von Ihnen eingetragene Frist erreicht:'],
                    'Lieferanten öffnen', route('supplier.list'), null, $details, [], null,
                    'Das sind Ihre eigenen Angaben, nicht geprüft und nur für Sie sichtbar. Jede Stufe (60, 30, 7 Tage, abgelaufen) wird nur einmal gemeldet.',
                ));
                foreach ($due as [$d, $stage]) {
                    $d->update(['reminded_stage' => $stage]);
                }
                $sent++;
            } catch (\Throwable $e) {
                report($e);   // bleibt offen: der nächste Lauf versucht es erneut
            }
        }

        return $sent;
    }
}
