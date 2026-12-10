<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\SupplierRadar\Models\Supplier;
use Illuminate\Support\Carbon;

/**
 * Belegbare Fakten für die Lieferanten-KI: die Lieferländer aller Konten (höchstens 25), ohne Namen von Lieferanten oder Kunden.
 * Die KI darf nur über diese Fakten sprechen und muss je Aussage Fakt-Nummer und wörtliches Zitat nennen. Keine Quellennamen.
 */
class SupplierFactsBuilder
{
    public function __construct(private SupplierAssessment $assessment, private SupplierBoard $board) {}

    /** @return array{group:string,products:array<string,string>,facts:array<string,array{product:?string,text:string}>,asof:?string} */
    public function forGroup(string $group): array
    {
        $cfg = AiGroups::get($group) ?? throw new \InvalidArgumentException("Unbekannte Gruppe: $group");
        $countries = Supplier::query()->selectRaw('country, count(*) as n')->groupBy('country')->orderByDesc('n')->limit(25)->pluck('country')->all();

        $facts = [];
        $n = 0;
        $add = function (?string $product, string $text) use (&$facts, &$n) {
            $text = str_replace([', Weltbank', ' der Weltbank', ' des Auswärtigen Amts', ' (GDACS)', ' (USGS)'], '', $text);   // Kunden sehen keine Quellennamen in KI-Texten
            $facts['F'.(++$n)] = ['product' => $product, 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 420)];
        };
        $add(null, 'Heutiges Datum: '.now('Europe/Vienna')->format('d.m.Y').'. Bewertet werden Länder, nicht Firmen. Konflikt-, Bonitäts- und Firmendaten liegen nicht vor');
        $has = false;
        foreach ($countries as $iso) {
            $r = $this->assessment->country($iso);
            $r['level'] !== 'unclear' && $has = true;
            $add($iso, sprintf('%s: Lage %s. %s', $r['name'], Labels::LEVEL[$r['level']], $r['headline']));
            foreach ($r['dimensions'] as $d) {
                $add($iso, $d['score'] === null
                    ? sprintf('%s – %s: %s', $r['name'], $d['label'], $d['text'])
                    : sprintf('%s – %s: %d von %d Punkten. %s', $r['name'], $d['label'], $d['score'], $d['max'], $d['text']));
            }
        }
        $asof = $this->board->fetchedAt();

        return [
            'group' => $cfg['name'], 'products' => collect($countries)->mapWithKeys(fn ($c) => [$c => config("supplier.countries.$c", $c)])->all(),
            'facts' => $facts, 'asof' => $countries !== [] && $has ? ($asof ? Carbon::parse($asof)->toDateTimeString() : now()->toDateTimeString()) : null,
        ];
    }
}
