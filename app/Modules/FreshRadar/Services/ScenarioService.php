<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Score;

/**
 * Ausfall-Szenario „Land X fällt aus“: Welche Sorten hängen direkt (aktuelle Herkunft) oder wesentlich (Importanteil) daran,
 * und gibt es eine Ausweichregion in einem anderen Land? Die Ausweichregionen sind redaktionell hinterlegt – keine Verfügbarkeitszusage.
 */
class ScenarioService
{
    /** Ab diesem Anteil am Importwert gilt ein Land als wesentlicher Lieferant (Startwert). */
    public const PARTNER_SHARE = 0.30;

    public function __construct(private DecisionBoard $board)
    {
    }

    /** @return list<array{iso:string,name:string,direct:int}> alle Länder, die aktuell Herkunft einer Sorte sind */
    public function countries(): array
    {
        $out = [];
        foreach ($this->board->rows() as $x) {
            $iso = $x['r']['region']['country'] ?? null;
            if ($iso) {
                $out[$iso]['iso'] = $iso;
                $out[$iso]['name'] = $x['r']['region']['country_name'] ?? $iso;
                $out[$iso]['direct'] = ($out[$iso]['direct'] ?? 0) + 1;
            }
        }
        uasort($out, fn ($a, $b) => $b['direct'] <=> $a['direct']);

        return array_values($out);
    }

    /** @return array{country:?Country,rows:list<array<string,mixed>>,summary:array<string,int>} */
    public function run(string $iso): array
    {
        $iso = strtoupper($iso);
        $country = Country::find($iso);
        $latest = Score::max('calculated_at');
        $inputs = $latest ? Score::where('calculated_at', $latest)->get(['product_id', 'input'])->keyBy('product_id') : collect();

        $rows = [];
        foreach ($this->board->rows() as $x) {
            $p = $x['product'];
            $direct = ($x['r']['region']['country'] ?? null) === $iso;
            $in = $inputs[$p->id]->input ?? [];
            $share = (float) ($in['hhi']['top'][$iso] ?? 0);
            $partial = ! $direct && $share >= self::PARTNER_SHARE;
            if (! $direct && ! $partial) {
                continue;
            }
            $alts = $p->relationLoaded('alternatives') ? $p->alternatives : $p->load('alternatives')->alternatives;
            $usable = $alts->filter(fn ($a) => $a->country_iso2 !== $iso)->values();
            $rows[] = [
                'product' => $p, 'kind' => $direct ? 'direct' : 'partial', 'share' => $partial ? $share : null,
                'impact' => $x['r']['impact']['level'] ?? null, 'level' => $x['r']['level'] ?? 'unclear',
                'alternatives' => $usable, 'no_alt' => $usable->isEmpty(),
            ];
        }
        $order = ['high' => 0, 'mid' => 1, 'low' => 2];
        usort($rows, fn ($a, $b) => [$a['kind'] === 'direct' ? 0 : 1, $order[$a['impact']] ?? 3] <=> [$b['kind'] === 'direct' ? 0 : 1, $order[$b['impact']] ?? 3]);

        return [
            'country' => $country, 'rows' => $rows,
            'summary' => [
                'direct' => collect($rows)->where('kind', 'direct')->count(),
                'partial' => collect($rows)->where('kind', 'partial')->count(),
                'no_alt' => collect($rows)->where('no_alt', true)->count(),
                'high' => collect($rows)->where('impact', 'high')->count(),
            ],
        ];
    }
}
