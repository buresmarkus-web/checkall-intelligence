<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Mail\SimpleMail;
use App\Models\AccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Zugangsanfrage von der Startseite. Speichert die Anfrage, benachrichtigt das Postfach (Adresse nur in der .env) und
 * bestätigt dem Anfragenden den Eingang. Es entsteht kein Konto – das schaltet der Administrator frei.
 * Spamschutz: Köderfeld, Zeit-Token (nicht zu schnell, nicht zu alt), höchstens 5 Anfragen je Stunde und Absender.
 */
class AccessRequestController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'company' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:190'], 'interest' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'], 'website' => ['nullable', 'max:0'], 'ts' => ['required', 'string'],
        ], ['consent.accepted' => 'Bitte der Speicherung Ihrer Angaben zustimmen.', 'website.max' => 'Ungültige Anfrage.']);

        // Zeit-Token: Bots senden sofort oder mit altem Token.
        try {
            $age = time() - (int) Crypt::decryptString($d['ts']);
        } catch (\Throwable) {
            $age = -1;
        }
        if ($age < 4 || $age > 7200) {
            return back()->withInput()->withErrors(['name' => 'Bitte das Formular erneut absenden.'])->withFragment('zugang');
        }

        // Gleiche Adresse mit offener Anfrage in den letzten 7 Tagen: keine zweite Zeile, gleiche Antwort (verrät nichts).
        $exists = AccessRequest::where('email', mb_strtolower($d['email']))->where('status', 'new')->where('created_at', '>=', now()->subDays(7))->exists();
        if (! $exists) {
            $r = AccessRequest::create([
                'name' => trim($d['name']), 'company' => $d['company'] ?? null, 'email' => mb_strtolower($d['email']),
                'interest' => $d['interest'] ?? null, 'consent_at' => now(), 'status' => 'new',
            ]);
            $this->notify($r);
        }

        return redirect()->to(route('portal').'?angefragt=1#zugang');
    }

    private function notify(AccessRequest $r): void
    {
        $to = config('freshradar.access.notify_to');
        try {
            if (! $to) {
                $r->update(['mail_status' => 'not_configured']);   // Anfrage bleibt im Admin sichtbar
            } else {
                Mail::to($to)->send(new SimpleMail('Neue Zugangsanfrage – CHECKALL Intelligence', 'Neue Zugangsanfrage', [
                    "Name: {$r->name}", 'Unternehmen: '.($r->company ?: '–'), "E-Mail: {$r->email}", 'Interesse: '.($r->interest ?: '–'),
                    'Freischalten oder ablehnen im Admin unter „Zugangsanfragen“.',
                ], replyAddress: $r->email));
                $r->update(['mail_status' => 'sent']);
            }
            // Eingangsbestätigung an den Anfragenden (ohne Zusage)
            Mail::to($r->email)->send(new SimpleMail('Ihre Anfrage bei CHECKALL Intelligence', 'Vielen Dank für Ihre Anfrage', [
                "Guten Tag {$r->name},", 'wir haben Ihre Anfrage erhalten und prüfen sie. Bei Freischaltung erhalten Sie eine E-Mail mit einem Link, über den Sie Ihr Passwort selbst festlegen.',
                'Wenn Sie keine Anfrage gestellt haben, können Sie diese E-Mail ignorieren.',
            ]));
        } catch (\Throwable $e) {
            $r->update(['mail_status' => 'failed']);
            Log::warning('Zugangsanfrage: Mailversand fehlgeschlagen ('.class_basename($e).')');   // ohne Adresse und Zugangsdaten im Log
        }
    }
}
