<?php

namespace App\Modules\FreshRadar\Services;

/**
 * Ordnet RASFF-Meldungen (Titel auf Englisch) Sorten zu – über eine redaktionelle Begriffsliste (rasff_begriffe.json).
 * Jede Meldung geht an die Sorte mit dem längsten passenden Begriff („red cabbage“ vor „cabbage“). Reine Anzeige, nicht im Score.
 */
class RasffMatcher
{
    /** @var array<string,list<string>>|null */
    private ?array $terms = null;

    /** @return array<string,list<string>> */
    private function terms(): array
    {
        if ($this->terms === null) {
            $d = json_decode((string) @file_get_contents(database_path('data/freshradar/rasff_begriffe.json')), true);
            $this->terms = is_array($d['begriffe'] ?? null) ? $d['begriffe'] : [];
        }

        return $this->terms;
    }

    /** Sorte, zu der die Meldung gehört (oder null, wenn kein Begriff passt). */
    public function productOf(string $subject): ?string
    {
        $text = mb_strtolower($subject);
        $best = null;
        $bestLen = 0;
        foreach ($this->terms() as $key => $list) {
            foreach ($list as $term) {
                $len = mb_strlen($term);
                if ($len > $bestLen && preg_match('/(?<![a-z])'.preg_quote($term, '/').'(?![a-z])/u', $text)) {
                    [$best, $bestLen] = [$key, $len];
                }
            }
        }

        return $best;
    }

    /**
     * @param  list<array{reference:?string,date:?string,subject:string}>  $items
     * @return array{mine:list<array>,other:int}
     */
    public function split(string $productKey, array $items): array
    {
        $mine = array_values(array_filter($items, fn ($n) => $this->productOf((string) ($n['subject'] ?? '')) === $productKey));

        return ['mine' => $mine, 'other' => count($items) - count($mine)];
    }
}
