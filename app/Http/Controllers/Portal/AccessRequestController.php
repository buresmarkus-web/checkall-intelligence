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
        // Empfänger der internen Meldung: das Anfrage-Postfach (falls in der .env gesetzt) UND alle aktiven Administratoren – so geht keine Anfrage unbemerkt ein.
        // Abschaltbar mit FRESHRADAR_NOTIFY_ADMINS=false (z. B. wenn Sie später nur das Postfach wollen).
        $internal = array_values(array_unique(array_filter(array_map('mb_strtolower', array_merge(
            $to ? [$to] : [],
            config('freshradar.access.notify_admins') ? \App\Models\User::where('role', 'admin')->where('active', true)->pluck('email')->all() : [],
        )))));
        try {
            if ($internal === [] || config('mail.default') === 'log') {
                $r->update(['mail_status' => 'not_configured']);   // Anfrage bleibt im Admin sichtbar; ohne echten Versand keine „Bestätigung“ vortäuschen

                return;
            } else {
                Mail::to($internal)->send(new SimpleMail('Neue Zugangsanfrage – CHECKALL Intelligence', 'Neue Zugangsanfrage', [
                    "Name: {$r->name}", 'Unternehmen: '.($r->company ?: '–'), "E-Mail: {$r->email}", 'Interesse: '.($r->interest ?: '–'),
                    'Freischalten oder ablehnen im Admin unter „Zugangsanfragen“.',
                ], replyAddress: $r->email));
                $r->update(['mail_status' => 'sent']);
            }
            // Eingangsbestätigung an den Anfragenden: bestätigt den Eingang, fasst die Angaben zusammen und erklärt die nächsten Schritte (ohne Zusage).
            Mail::to($r->email)->send(new SimpleMail('Wir haben Ihre Anfrage erhalten – CHECKALL Intelligence', 'Vielen Dank für Ihre Anfrage', [
                "Guten Tag {$r->name},",
                'Ihre Anfrage für einen Zugang zu CHECKALL Intelligence ist bei uns eingegangen und wird jetzt bearbeitet.',
            ], details: array_filter([
                'Name' => $r->name, 'Unternehmen' => $r->company, 'E-Mail' => $r->email, 'Interesse' => $r->interest,
            ]), steps: [
                'Wir prüfen Ihre Anfrage.',
                'Bei Freischaltung erhalten Sie eine weitere E-Mail mit einem persönlichen Link.',
                'Über diesen Link legen Sie Ihr Passwort selbst fest – danach können Sie sich anmelden.',
            ], stepsTitle: 'So geht es weiter', note: 'Sie müssen nichts weiter tun. Wenn Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail einfach ignorieren – es wird dann kein Zugang eingerichtet.',
                replyAddress: $to ?: null));
        } catch (\Throwable $e) {
            $r->update(['mail_status' => 'failed']);
            Log::warning('Zugangsanfrage: Mailversand fehlgeschlagen ('.class_basename($e).')');   // ohne Adresse und Zugangsdaten im Log
        }
    }
}
