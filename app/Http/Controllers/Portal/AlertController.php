<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LevelAlert;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use App\Support\LevelAlertRunner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** „Meine Alarme“: Lage-Alarme für alle Radare, die das Konto sehen darf, an einer Stelle (Preisalarme der Rohstoffe stehen bei „Meine Rohstoffe“). */
class AlertController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $radars = \App\Support\Radars::of($u);
        $subjects = array_intersect_key(LevelAlertRunner::subjects($u->id), array_flip($radars));

        return view('app.alerts', [
            'alerts' => LevelAlert::where('user_id', $u->id)->orderBy('radar')->orderBy('id')->get()->filter(fn ($a) => in_array($a->radar, $radars, true)),
            'subjects' => $subjects, 'radars' => $radars,
            'priceAlerts' => in_array('commodity', $radars, true) ? CommodityWatch::where('user_id', $u->id)->whereNotNull('alert_pct')->count() : 0,
        ]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $subjects = LevelAlertRunner::subjects($u->id);
        $d = $request->validate([
            'radar' => ['required', Rule::in(array_keys($subjects))],
            'subject' => ['required', 'string'],
            'min_level' => ['required', Rule::in([...array_keys(LevelAlert::LEVELS), 'off'])],   // „off“ = Alarm entfernen (Auswahl an der Strecke)
        ], ['*' => 'Bitte Bereich, Eintrag und Stufe wählen.']);
        abort_unless($u->canSeeRadar($d['radar']), 403);
        abort_unless(isset($subjects[$d['radar']][$d['subject']]), 422);
        if ($d['min_level'] === 'off') {
            LevelAlert::where(['user_id' => $u->id, 'radar' => $d['radar'], 'subject' => $d['subject']])->delete();

            return back()->with('ok', 'Alarm ausgeschaltet.');
        }
        LevelAlert::updateOrCreate(['user_id' => $u->id, 'radar' => $d['radar'], 'subject' => $d['subject']], ['min_level' => $d['min_level'], 'armed' => true]);

        return back()->with('ok', 'Alarm gespeichert. Sie bekommen eine E-Mail, sobald die Lage diese Stufe erreicht.');
    }

    /** Wochenbriefing je Bereich an-/abwählen (wirksam erst nach Freigabe des Versands). */
    public function briefing(Request $request)
    {
        $u = $request->user();
        $allowed = \App\Support\Radars::of($u);
        $chosen = array_values(array_intersect($allowed, array_map('strval', (array) $request->input('radars', []))));
        $update = ['briefing_radars' => $chosen];
        if ($request->has('markets_sent')) {   // Marktauswahl nur, wenn das Formular sie anbot (Kunden mit mehreren Märkten)
            $update['briefing_markets'] = array_values(array_intersect($u->marketKeys(), array_map('strval', (array) $request->input('markets', []))));
        }
        $u->update($update);

        return back()->with('ok', $chosen === [] ? 'Wochenbriefing ausgeschaltet.' : 'Wochenbriefing gespeichert.');
    }

    public function destroy(Request $request, LevelAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 403);
        $alert->delete();

        return back()->with('ok', 'Alarm gelöscht.');
    }
}
