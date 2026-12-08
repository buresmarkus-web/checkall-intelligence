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
        $radars = array_values(array_filter(['fresh', 'energy', 'commodity'], fn ($r) => $u->canSeeRadar($r)));
        $subjects = array_intersect_key(LevelAlertRunner::subjects(), array_flip($radars));

        return view('app.alerts', [
            'alerts' => LevelAlert::where('user_id', $u->id)->orderBy('radar')->orderBy('id')->get()->filter(fn ($a) => in_array($a->radar, $radars, true)),
            'subjects' => $subjects, 'radars' => $radars,
            'priceAlerts' => in_array('commodity', $radars, true) ? CommodityWatch::where('user_id', $u->id)->whereNotNull('alert_pct')->count() : 0,
        ]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $subjects = LevelAlertRunner::subjects();
        $d = $request->validate([
            'radar' => ['required', Rule::in(array_keys($subjects))],
            'subject' => ['required', 'string'],
            'min_level' => ['required', Rule::in(array_keys(LevelAlert::LEVELS))],
        ], ['*' => 'Bitte Bereich, Eintrag und Stufe wählen.']);
        abort_unless($u->canSeeRadar($d['radar']), 403);
        abort_unless(isset($subjects[$d['radar']][$d['subject']]), 422);
        LevelAlert::updateOrCreate(['user_id' => $u->id, 'radar' => $d['radar'], 'subject' => $d['subject']], ['min_level' => $d['min_level'], 'armed' => true]);

        return back()->with('ok', 'Alarm gespeichert. Sie bekommen eine E-Mail, sobald die Lage diese Stufe erreicht.');
    }

    /** Wochenbriefing per E-Mail ein-/ausschalten (wirksam erst nach Freigabe des Versands). */
    public function briefing(Request $request)
    {
        $on = $request->boolean('briefing');
        $request->user()->update(['briefing' => $on]);

        return back()->with('ok', $on ? 'Wochenbriefing eingeschaltet.' : 'Wochenbriefing ausgeschaltet.');
    }

    public function destroy(Request $request, LevelAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 403);
        $alert->delete();

        return back()->with('ok', 'Alarm gelöscht.');
    }
}
