<?php

namespace App\Modules\EconomyRadar\Services;

use App\Modules\EconomyRadar\Risk\GartenbauEngine;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\SupplierRadar\Services\SupplierAssessment;

/** Liest die Gartenbau-Reihen für einen Markt und bewertet sie. Ohne frische Reihe: Datenlücke mit Grund (nie 0). */
class GartenbauBoard
{
    public function engine(): GartenbauEngine
    {
        return new GartenbauEngine(config('gartenbau_methodik'));
    }

    /** @return array<string,Observation> */
    private function latest(string $type, string $market): array
    {
        $max = (int) config('freshradar.sources.eurostat_gartenbau.max_age_minutes', 86400);

        return Observation::where('source_key', 'eurostat_gartenbau')->where('subject_type', $type)->where('market', $market)->orderByDesc('fetched_at')->orderByDesc('id')->get()->unique('subject_key')
            ->filter(fn ($o) => $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)))->keyBy('subject_key')->all();
    }

    /** @return array<string,mixed> */
    public function forMarket(string $market): array
    {
        $trade = $this->latest('trade', $market);
        $fert = $this->latest('fertiliser', $market)['c2015'] ?? null;
        $countries = app(SupplierAssessment::class);
        $cfg = config('gartenbau_methodik.trade');
        $products = [];
        foreach (config('gartenbau.products') as $hs => $name) {
            $o = $trade["$hs|WORLD"] ?? null;
            $total = $o && $o->status === 'ok' ? $this->engine()->trade((array) ($o->payload['points'] ?? []))
                : ['level' => 'unclear', 'urgency' => 'data', 'headline' => 'Datenlücke: '.($o ? ($o->gap_reason ?: 'keine Reihe') : 'noch nicht abgerufen oder veraltet'), 'pct3' => null, 'pct12' => null, 'sum3' => null, 'sum12' => null, 'last_month' => null, 'dimensions' => [], 'reasons' => []];
            $partners = [];
            $flags = [];
            foreach (config('gartenbau.partners') as $p) {
                $po = $trade["$hs|$p"] ?? null;
                if (! $po || $po->status !== 'ok') {
                    continue;
                }
                $pts = (array) ($po->payload['points'] ?? []);
                $r = $this->engine()->trade($pts);
                $share = ($r['sum12'] !== null && ($total['sum12'] ?? 0) > 0) ? $r['sum12'] / $total['sum12'] : null;
                $c = $countries->country($p);
                $flag = $share !== null && $r['pct3'] !== null && $share >= $cfg['partner_share_min'] && $r['pct3'] <= $cfg['partner_drop_pct'];
                $nm = config("supplier.countries.$p", $p);
                $flag && $flags[] = sprintf('Einfuhr aus %s: %s %% in 3 Monaten (Anteil %s %%)', $nm, number_format($r['pct3'], 0, ',', '.'), number_format($share * 100, 0, ',', '.'));
                $partners[] = ['code' => $p, 'name' => $nm, 'pct3' => $r['pct3'], 'sum3' => $r['sum3'], 'share' => $share, 'last_month' => $r['last_month'], 'flag' => $flag, 'country_level' => $c['level'], 'country_headline' => $c['headline']];
            }
            usort($partners, fn ($a, $b) => ($a['pct3'] ?? 1e9) <=> ($b['pct3'] ?? 1e9));
            $products[$hs] = ['name' => $name, 'total' => $total, 'partners' => $partners, 'flags' => $flags, 'fetched' => $o?->fetched_at];
        }
        $points = $fert && $fert->status === 'ok' ? (array) ($fert->payload['points'] ?? []) : [];
        $fertiliser = $points ? app(EconomyBoard::class)->engine()->price($points, 'mid') + ['series' => array_map(fn ($p) => (float) $p[1], array_slice($points, -24))]
            : ['level' => 'unclear', 'urgency' => 'data', 'headline' => 'Datenlücke: '.($fert ? ($fert->gap_reason ?: 'keine Reihe für dieses Land') : 'noch nicht abgerufen oder veraltet'), 'last' => null, 'last_month' => null, 'pct1' => null, 'pct3' => null, 'pct12' => null, 'series' => []];

        return ['reporter' => isset(config('gartenbau.reporters')[$market]), 'products' => $products, 'fertiliser' => $fertiliser, 'fetched' => collect($trade)->max(fn ($o) => $o->fetched_at)];
    }
}
