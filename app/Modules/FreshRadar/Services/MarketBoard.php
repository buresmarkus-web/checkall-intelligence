<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use Illuminate\Support\Collection;

/**
 * Markt & Relevanz: Importwert und -menge (12 vollständige Monate), AT-Ernte, heimischer Angebotsanteil, Herkunftskonzentration.
 * Reine Anzeige mit Quelle und Stand, nicht im Score. Fehlt ein Teil, steht Datenlücke mit Grund – nie 0.
 */
class MarketBoard
{
    /** @return Collection<int,array<string,mixed>> */
    public function rows(): Collection
    {
        $cfg = config('freshradar_methodik');
        $window = (int) $cfg['market']['window_months'];

        $m = \App\Support\Market::current();
        $src = \App\Support\Market::profile()['imports_source'] ?? 'comext_imports';
        $values = Observation::where('source_key', $src)->where('market', $m)->where('metric', 'import_value_eur')->where('status', 'ok')->orderByDesc('period')->get()->groupBy('subject_key');
        $quantities = Observation::where('source_key', $src)->where('market', $m)->where('metric', 'import_quantity_100kg')->where('status', 'ok')->get()->groupBy('subject_key');
        $qtyGaps = Observation::where('source_key', $src)->where('market', $m)->where('metric', 'import_quantity_100kg')->where('status', 'gap')->get()->keyBy('subject_key');
        $valGaps = Observation::where('source_key', $src)->where('market', $m)->where('metric', 'import_value_eur')->where('status', 'gap')->get()->keyBy('subject_key');
        $crops = Observation::where('source_key', 'apro_crops')->where('market', $m)->where('status', 'ok')->orderByDesc('period')->get()->groupBy('subject_key');
        $latest = Score::max('calculated_at');
        $scores = $latest ? Score::where('calculated_at', $latest)->get()->keyBy('product_id') : collect();

        return Product::where('active', true)->orderBy('name_de')->get()->map(function (Product $p) use ($values, $quantities, $qtyGaps, $valGaps, $crops, $scores, $cfg, $window) {
            $in = $scores[$p->id]->input ?? [];
            $in = is_array($in) ? $in : (json_decode($in, true) ?: []);
            $res = $scores[$p->id]->result ?? [];
            $res = is_array($res) ? $res : (json_decode($res, true) ?: []);

            // Importe: letzte vollständig gemeldete Monate (gleiche Regel wie bei der Konzentration)
            $imp = $this->imports($p->hs_code, $values[$p->hs_code] ?? collect(), $quantities[$p->hs_code] ?? collect(), $valGaps, $qtyGaps, $cfg, $window);

            // AT-Ernte (Eurostat: 1.000 t)
            $harvest = ['gap' => $p->culture_code ? 'keine AT-Erntemenge gemeldet' : 'keine Anbaukultur zugeordnet (nicht erfasst)'];
            $crop = $p->culture_code ? ($crops[$p->culture_code] ?? collect())->first() : null;
            if ($crop && $crop->value > 0) {
                $harvest = ['t' => $crop->value * 1000, 'year' => $crop->period, 'asof' => $crop->fetched_at];
            } elseif ($crop) {
                $harvest = ['gap' => 'Eurostat meldet 0 t Ernte (nicht als Wert gewertet)'];
            }

            // heimischer Angebotsanteil
            $share = ['gap' => $harvest['gap'] ?? ($imp['gap_qty'] ?? null)];
            if (isset($harvest['t'], $imp['tons'])) {
                $share = ['value' => $harvest['t'] / ($harvest['t'] + $imp['tons'])];
            }

            $h = $in['hhi'] ?? null;
            $hhi = is_array($h) && ! isset($h['gap']) ? [
                'value' => $h['value'], 'period' => $h['period'], 'partners' => $h['partners'], 'top' => $h['top'] ?? [],
                'label' => $h['value'] >= $cfg['market']['hhi_high'] ? 'hoch' : ($h['value'] >= $cfg['market']['hhi_mid'] ? 'mittel' : 'niedrig'),
            ] : ['gap' => is_array($h) ? ($h['gap'] ?? 'keine Daten') : 'keine Berechnung vorhanden'];

            return [
                'product' => $p, 'imports' => $imp, 'harvest' => $harvest, 'share' => $share, 'hhi' => $hhi,
                'weight' => $in['market_weight'] ?? null, 'weight_note' => $in['market_note'] ?? null,
                'impact' => $res['impact']['level'] ?? null,
            ];
        });
    }

    private function imports(?string $hs, Collection $values, Collection $quantities, $valGaps, $qtyGaps, array $cfg, int $window): array
    {
        if ($hs === null) {
            return ['gap' => 'kein HS-Code hinterlegt'];
        }
        if ($values->isEmpty()) {
            return ['gap' => $valGaps[$hs]->gap_reason ?? 'keine Importdaten abgerufen'];
        }
        $c = $cfg['import'];
        $counts = $values->take(12)->map(fn ($o) => (int) ($o->payload['partner_count'] ?? 0))->sort()->values();
        $need = max($c['min_partners'], (int) ceil($counts[intdiv($counts->count(), 2)] * $c['complete_share']));
        $complete = $values->filter(fn ($o) => ($o->payload['partner_count'] ?? 0) >= $need)->take($window)->values();
        if ($complete->count() < $cfg['impact']['min_months_for_market']) {
            return ['gap' => "nur {$complete->count()} vollständig gemeldete Monate (mindestens {$cfg['impact']['min_months_for_market']} nötig)"];
        }
        $periods = $complete->pluck('period')->sort()->values();
        $out = [
            'eur' => $complete->sum('value'), 'months' => $complete->count(), 'from' => $periods->first(), 'to' => $periods->last(),
            'asof' => $complete->max('fetched_at'),
        ];

        // Menge nur, wenn für jeden dieser Monate eine Mengenmeldung vorliegt – sonst Lücke statt Teilsumme.
        $byPeriod = $quantities->keyBy('period');
        if ($periods->every(fn ($p) => $byPeriod->has($p))) {
            $out['tons'] = $periods->sum(fn ($p) => $byPeriod[$p]->value) / 10;   // 100 kg → t
        } else {
            $out['gap_qty'] = $qtyGaps[$hs]->gap_reason ?? 'Importmenge noch nicht vollständig abgerufen';
        }

        return $out;
    }
}
