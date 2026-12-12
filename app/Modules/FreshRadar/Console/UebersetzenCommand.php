<?php

namespace App\Modules\FreshRadar\Console;

use App\Models\Translation;
use App\Models\User;
use App\Modules\CommodityRadar\Services\CommodityBoard;
use App\Support\Translator;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Übersetzt die Kundenseiten vorab ins Englische: ruft sie im Namen des ersten Administrators auf Englisch auf; die Übersetzung speichert jeden neuen Text.
 * So müssen Kunden nie auf die erste Übersetzung warten. Läuft im Rahmen des Tagesbudgets; mehrere Durchgänge, bis nichts Neues mehr kommt.
 */
class UebersetzenCommand extends Command
{
    protected $signature = 'freshradar:uebersetzen {--durchgaenge=4 : höchstens so viele Durchgänge} {--nur-neue : nur die marktunabhängigen Seiten (Logistik, Lieferanten, Hilfe, Startseite) – schneller}';

    protected $description = 'Übersetzt die Kundenseiten vorab ins Englische (Speicher füllen)';

    public function handle(): int
    {
        if (! Translator::enabled()) {
            $this->warn('Übersetzung ist ausgeschaltet – nichts zu tun.');

            return self::SUCCESS;
        }
        $admin = User::where('role', 'admin')->where('active', true)->orderBy('id')->first();
        if (! $admin) {
            $this->error('Kein aktiver Administrator.');

            return self::FAILURE;
        }
        $urls = $this->urls();
        if ($this->option('nur-neue')) {
            $urls = array_values(array_filter($urls, fn ($u) => ! str_contains($u, 'markt=')));
        }
        $before = Translation::count();
        $kernel = app(Kernel::class);
        for ($pass = 1; $pass <= (int) $this->option('durchgaenge'); $pass++) {
            $n = Translation::count();
            foreach ($urls as $url) {
                try {
                    Auth::guard('web')->setUser($admin);
                    $req = Request::create($url, 'GET');
                    $req->headers->set('X-Force-Locale', 'en');   // nur in der Konsole wirksam
                    $res = $kernel->handle($req);
                    $kernel->terminate($req, $res);
                } catch (\Throwable $e) {
                    $this->warn('Seite übersprungen: '.$url.' ('.class_basename($e).')');
                }
            }
            $new = Translation::count() - $n;
            $this->line("Durchgang $pass: $new neue Übersetzungen");
            if ($new === 0) {
                break;
            }
        }
        $this->info(sprintf('Fertig: %d neue Übersetzungen, heute %.2f € von %.2f €', Translation::count() - $before, Translator::spentToday(), (float) config('freshradar_ki.translation.daily_budget_eur')));

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function urls(): array
    {
        $routes = ['/', '/anmelden', '/app/obst-gemuese', '/app/obst-gemuese/sorten', '/app/obst-gemuese/regionen', '/app/obst-gemuese/wetter', '/app/obst-gemuese/massnahmen', '/app/obst-gemuese/ki', '/app/obst-gemuese/erklaerung', '/app/obst-gemuese/entscheidungen', '/app/obst-gemuese/saison', '/app/obst-gemuese/markt', '/app/obst-gemuese/szenario', '/app/obst-gemuese/sorte/apfel', '/app/obst-gemuese/sorte/banane',
            '/app/energie', '/app/energie/energietraeger', '/app/energie/vergleich', '/app/energie/massnahmen', '/app/energie/ki', '/app/energie/erklaerung',
            '/app/rohstoffe', '/app/rohstoffe/liste', '/app/rohstoffe/vergleich', '/app/rohstoffe/massnahmen', '/app/rohstoffe/ki', '/app/rohstoffe/erklaerung',
            '/app/rohstoffe/kupfer', '/app/rohstoffe/gold', '/app/rohstoffe/weizen', '/app/wetter-europa', '/app/alarme', '/app/konto'];
        // Marktunabhängige Kundenseiten (Logistik, Lieferanten, Rohstoff-Materialien, Startseite, Hilfe): einmal genügt. Eigene Listen („meine …“) erscheinen mit den Texten des Administrator-Kontos.
        $once = ['/app', '/app/hilfe', '/app/suche?q=ha', '/app/rohstoffe/materialien', '/app/rohstoffe/gartenbau',
            '/app/logistik', '/app/logistik/verkehrstraeger', '/app/logistik/routen', '/app/logistik/szenario', '/app/logistik/vergleich', '/app/logistik/massnahmen', '/app/logistik/ki', '/app/logistik/erklaerung',
            '/app/lieferanten', '/app/lieferanten/meine', '/app/lieferanten/laender', '/app/lieferanten/sorgfalt', '/app/lieferanten/szenario', '/app/lieferanten/massnahmen', '/app/lieferanten/ki', '/app/lieferanten/erklaerung'];
        $urls = $once;
        foreach ($routes as $r) {
            foreach (['AT', 'DE', 'CH'] as $m) {
                $urls[] = $r.'?markt='.$m;
            }
        }

        return $urls;
    }
}
