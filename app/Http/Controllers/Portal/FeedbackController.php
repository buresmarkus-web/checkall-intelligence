<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Mail\SimpleMail;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Rückmeldung senden: wird gespeichert und per Mail an die Verwalter weitergegeben (nicht an den Absender). */
class FeedbackController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Feedback::KINDS))], 'text' => ['required', 'string', 'max:2000'], 'page' => ['nullable', 'string', 'max:120'],
        ], ['text.required' => 'Bitte schreiben Sie kurz, worum es geht.', 'text.max' => 'Bitte höchstens 2000 Zeichen.', 'kind.*' => 'Bitte eine Art wählen.']);
        $page = preg_match('#^/[A-Za-z0-9/_\-]*$#', (string) ($d['page'] ?? '')) ? $d['page'] : null;   // nur ein interner Pfad, nie eine fremde Adresse
        $f = Feedback::create(['user_id' => $request->user()->id, 'kind' => $d['kind'], 'page' => $page, 'text' => trim($d['text'])]);
        foreach (User::where('role', 'admin')->pluck('email') as $to) {
            try {
                Mail::to($to)->send(new SimpleMail('Rückmeldung ('.Feedback::KINDS[$f->kind].') – CHECKALL Intelligence', 'Neue Rückmeldung', [$f->text], null, null, null,
                    ['Von' => $request->user()->email, 'Art' => Feedback::KINDS[$f->kind], 'Seite' => $page ?: '–']));
            } catch (\Throwable $e) {
                report($e);   // die Rückmeldung ist gespeichert; ein Mailfehler darf den Nutzer nicht stören
            }
        }

        return back()->with('ok', 'Danke! Ihre Rückmeldung ist angekommen.');
    }
}
