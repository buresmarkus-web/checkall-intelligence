<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Services\LogisticsNodes;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Support\TableReader;

/**
 * Prüft die bereits eingetragenen Lieferanten und Strecken eines Kontos auf Unstimmigkeiten (alte Einträge, Tippfehler, Pflichtangaben, die später dazukamen)
 * und sagt dem Kunden, was zu tun ist – mit Link zum Ändern. „fix“ = beeinträchtigt die Bewertung, „hint“ = Hinweis zur Vollständigkeit. Schreibt nichts.
 */
class DataQuality
{
    /** @return list<array{kind:string,id:int,subject:string,severity:string,message:string,url:string}> */
    public function forUser(int $userId): array
    {
        $out = [];
        $norm = fn (string $s) => (new TableReader)->norm($s);
        $countries = config('supplier.countries');
        $cats = SupplierCategories::all();
        $mk = function (string $kind, int $id, string $subject, string $sev, string $msg) use (&$out) {
            $out[] = ['kind' => $kind, 'id' => $id, 'subject' => $subject, 'severity' => $sev, 'message' => $msg, 'url' => $kind === 'supplier' ? route('supplier.show', $id) : route('logistics.routes.edit', $id)];
        };

        $seen = [];
        foreach (Supplier::where('user_id', $userId)->orderBy('id')->get() as $s) {
            $label = $s->name !== '' ? $s->name : '(ohne Namen)';
            if (mb_strlen(trim($s->name)) < 2) {
                $mk('supplier', $s->id, $label, 'fix', 'Der Name fehlt oder ist zu kurz. Bitte einen Namen eintragen.');
            }
            if (! isset($countries[$s->country])) {
                $mk('supplier', $s->id, $label, 'fix', 'Das Land „'.$s->country.'“ ist nicht in unserer Liste. Bitte ein Land wählen – sonst kann die Lage nicht bewertet werden.');
            }
            if (($s->share_pct !== null && ($s->share_pct < 0 || $s->share_pct > 100)) || ($s->stock_days !== null && ($s->stock_days < 0 || $s->stock_days > 3650))) {
                $mk('supplier', $s->id, $label, 'fix', 'Einkaufsanteil oder Lagerreichweite liegen außerhalb des erlaubten Bereichs (0–100 %, 0–3650 Tage). Bitte korrigieren.');
            }
            if ($s->category !== null && ! isset($cats[$s->category])) {
                $mk('supplier', $s->id, $label, 'hint', 'Die Warengruppe gibt es in unserer Liste nicht mehr. Bitte neu wählen.');
            } elseif ($s->category === null) {
                $mk('supplier', $s->id, $label, 'hint', $s->goods ? 'Die Warengruppe fehlt. Bitte aus der Liste wählen – so lassen sich Ihre Lieferanten nach Warengruppe ordnen.' : 'Warengruppe und Produkt fehlen – so sehen Sie später nicht, was dieser Lieferant liefert.');
            }
            $key = $norm($s->name).'|'.$s->country;
            if (isset($seen[$key])) {
                $mk('supplier', $s->id, $label, 'hint', 'Dieser Lieferant ist doppelt vorhanden (gleicher Name und gleiches Land). Bitte einen löschen.');
            }
            $seen[$key] = true;
        }

        $catalog = null;
        $modes = config('logisticsradar_methodik.modes');
        $seen = [];
        foreach (LogisticsRoute::where('user_id', $userId)->orderBy('id')->get() as $r) {
            $label = $r->name !== '' ? $r->name : '(ohne Namen)';
            $catalog ??= app(LogisticsNodes::class)->catalog();
            if (trim($r->name) === '') {
                $mk('route', $r->id, $label, 'fix', 'Der Name der Strecke fehlt. Bitte einen Namen eintragen.');
            }
            if (! isset($modes[$r->mode])) {
                $mk('route', $r->id, $label, 'fix', 'Den Verkehrsträger „'.$r->mode.'“ gibt es nicht mehr. Bitte die Strecke neu anlegen.');
            }
            if (! $r->from_country && ! $r->to_country) {
                $mk('route', $r->id, $label, 'fix', 'Start und Ziel fehlen. Bitte beide Länder wählen – sie fließen in die Bewertung der Strecke ein.');
            } else {
                foreach (['from_country' => 'Start', 'to_country' => 'Ziel'] as $f => $what) {
                    if (! $r->$f) {
                        $mk('route', $r->id, $label, 'fix', 'Das Land des '.$what.'s fehlt. Bitte wählen – es fließt in die Bewertung der Strecke ein.');
                    } elseif (! isset($countries[$r->$f])) {
                        $mk('route', $r->id, $label, 'fix', 'Das Land des '.$what.'s („'.$r->$f.'“) ist nicht in unserer Liste. Bitte ein Land wählen.');
                    }
                }
            }
            foreach ((array) $r->nodes as $k) {
                if (isset($catalog[$r->mode][$k])) {
                    continue;
                }
                $elsewhere = collect($catalog)->contains(fn ($items) => isset($items[$k]));
                $mk('route', $r->id, $label, 'fix', $elsewhere
                    ? 'Die Station „'.$k.'“ passt nicht zum Verkehrsträger dieser Strecke. Bitte die Strecke neu anlegen.'
                    : 'Die Station „'.$k.'“ gibt es nicht mehr. Bitte die Strecke neu anlegen.');
            }
            $key = $norm($r->name).'|'.$r->mode;
            if (isset($seen[$key])) {
                $mk('route', $r->id, $label, 'hint', 'Diese Strecke ist doppelt vorhanden (gleicher Name und Verkehrsträger). Bitte eine löschen.');
            }
            $seen[$key] = true;
        }

        return $out;
    }

    /** Nur Zahlen über alle Konten (für die Verwaltung; keine Namen, keine Inhalte). */
    public function totals(): array
    {
        $t = ['suppliers' => 0, 'routes' => 0, 'fix' => 0, 'hint' => 0, 'users' => 0];
        $ids = Supplier::distinct()->pluck('user_id')->merge(LogisticsRoute::distinct()->pluck('user_id'))->unique();
        foreach ($ids as $id) {
            $f = collect($this->forUser($id));
            if ($f->isEmpty()) {
                continue;
            }
            $t['users']++;
            $t['suppliers'] += $f->where('kind', 'supplier')->pluck('id')->unique()->count();
            $t['routes'] += $f->where('kind', 'route')->pluck('id')->unique()->count();
            $t['fix'] += $f->where('severity', 'fix')->count();
            $t['hint'] += $f->where('severity', 'hint')->count();
        }

        return $t;
    }
}
