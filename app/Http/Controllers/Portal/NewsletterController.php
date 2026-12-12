<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Support\Newsletter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Newsletter: Anmeldung (Double-Opt-in), Bestätigung, Abmeldung mit einem Klick. Der Inhalt des Newsletters folgt später.
 * Die öffentliche Anmeldung ist abgeschaltet, solange der Betreiber sie nicht im Admin freigibt (siehe Newsletter::publicEnabled).
 */
class NewsletterController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(Newsletter::publicEnabled(), 404);
        $d = $request->validate([
            'name' => ['nullable', 'string', 'max:120'], 'email' => ['required', 'email:rfc', 'max:190'],
            'consent' => ['accepted'], 'website' => ['nullable', 'max:0'], 'ts' => ['required', 'string'],
        ], ['consent.accepted' => 'Bitte der Anmeldung zustimmen.', 'website.max' => 'Ungültige Anfrage.']);

        try {
            $age = time() - (int) Crypt::decryptString($d['ts']);
        } catch (\Throwable) {
            $age = -1;
        }
        if ($age < 4 || $age > 7200) {
            return back()->withInput()->withErrors(['email' => 'Bitte das Formular erneut absenden.'])->withFragment('newsletter');
        }
        Newsletter::request($d['email'], $d['name'] ?? null, 'website', $request->ip());

        // Immer dieselbe Antwort – so lässt sich nicht herausfinden, wer schon angemeldet ist.
        return redirect()->to(route('portal').'?newsletter=1#newsletter');
    }

    public function confirm(Request $request, int $id, string $sig)
    {
        $s = NewsletterSubscriber::find($id);
        if ($s && $s->status === 'active' && hash_equals(Newsletter::sign('confirm:'.$s->id.':'.($s->requested_at?->timestamp ?? 0)), $sig)) {
            return $this->page('Sie sind angemeldet', 'Diese Adresse ist bereits für den Newsletter bestätigt. Danke!', $s);
        }
        if (! $s || ! Newsletter::validConfirm($s, $sig)) {
            return $this->page('Link nicht gültig', 'Dieser Bestätigungslink ist abgelaufen oder nicht gültig. Sie können sich auf der Startseite erneut anmelden.', null, 410);
        }
        Newsletter::confirm($s);

        return $this->page('Anmeldung bestätigt', 'Danke – Sie erhalten künftig den Newsletter von CHECKALL Intelligence. Abmelden können Sie sich jederzeit mit einem Klick.', $s);
    }

    /** Seite mit Knopf „Jetzt abmelden“. Erst der Klick (POST) meldet ab – so melden Link-Prüfer in Mailprogrammen niemanden versehentlich ab. */
    public function unsubscribeForm(int $id, string $sig)
    {
        $s = NewsletterSubscriber::find($id);
        if (! $s || ! Newsletter::validUnsubscribe($s, $sig)) {
            return $this->page('Link nicht gültig', 'Dieser Abmeldelink ist nicht gültig. Sie können sich mit Ihrer E-Mail-Adresse abmelden.', null, 410, true);
        }

        return view('newsletter.page', ['title' => 'Newsletter abmelden', 'text' => 'Möchten Sie den Newsletter von CHECKALL Intelligence nicht mehr erhalten?', 'unsubscribeUrl' => Newsletter::unsubscribeUrl($s), 'done' => false]);
    }

    public function unsubscribe(int $id, string $sig)
    {
        $s = NewsletterSubscriber::find($id);
        if (! $s || ! Newsletter::validUnsubscribe($s, $sig)) {
            return $this->page('Link nicht gültig', 'Dieser Abmeldelink ist nicht gültig. Sie können sich mit Ihrer E-Mail-Adresse abmelden.', null, 410, true);
        }
        Newsletter::unsubscribe($s);

        return $this->page('Sie sind abgemeldet', 'Sie erhalten keinen Newsletter mehr. Es tut uns leid, dass Sie gehen – Sie können sich jederzeit wieder anmelden.', $s);
    }

    public function unsubscribeByEmailForm()
    {
        return view('newsletter.page', ['title' => 'Newsletter abmelden', 'text' => 'Geben Sie Ihre E-Mail-Adresse ein. Wenn sie angemeldet ist, senden wir Ihnen einen Link zum Abmelden.', 'emailForm' => true, 'done' => false]);
    }

    public function unsubscribeByEmail(Request $request)
    {
        $d = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        Newsletter::sendUnsubscribeLink($d['email']);

        // Immer dieselbe Antwort (verrät nicht, ob die Adresse angemeldet ist).
        return $this->page('Bitte E-Mail prüfen', 'Wenn diese Adresse angemeldet ist, haben wir einen Link zum Abmelden gesendet.', null);
    }

    /** Konto: Newsletter an-/abmelden (für angemeldete Benutzer). */
    public function account(Request $request)
    {
        $d = $request->validate(['aktion' => ['required', 'in:an,ab']]);
        if ($d['aktion'] === 'an') {
            Newsletter::subscribeUser($request->user(), $request->ip());
            $msg = 'Sie erhalten jetzt den Newsletter. Abmelden können Sie sich hier jederzeit wieder.';
        } else {
            Newsletter::unsubscribeEmail($request->user()->email);
            $msg = 'Sie sind vom Newsletter abgemeldet.';
        }

        return redirect()->route('app.account')->with('status', $msg);
    }

    private function page(string $title, string $text, ?NewsletterSubscriber $s, int $status = 200, bool $emailForm = false)
    {
        return response()->view('newsletter.page', ['title' => $title, 'text' => $text, 'emailForm' => $emailForm, 'done' => true], $status);
    }
}
