<?php

namespace App\Support;

/** Findet ein Land aus Text (deutscher/englischer Name, Kürzel, gängige Schreibweisen, Umlaute egal) und schlägt bei Tippfehlern das ähnlichste vor. Grundlage der Importe. */
class CountryLookup
{
    /** @var array<string,string>|null normalisierter Name => ISO2 */
    private ?array $map = null;

    private function norm(string $s): string
    {
        return (new TableReader)->norm($s);
    }

    private function map(): array
    {
        if ($this->map === null) {
            $m = [];
            foreach (config('supplier.countries') as $iso => $de) {
                $m[$this->norm($de)] = $iso;
                $m[$this->norm($iso)] = $iso;
            }
            foreach (config('supplier.quake_names') as $en => $iso) {
                if (isset(config('supplier.countries')[$iso])) {
                    $m[$this->norm($en)] ??= $iso;
                }
            }
            foreach (config('supplier.import.country_aliases') as $alias => $iso) {
                $m[$alias] ??= $iso;
            }
            $this->map = $m;
        }

        return $this->map;
    }

    public function find(string $text): ?string
    {
        $k = $this->norm($text);

        return $this->map()[$k] ?? $this->map()[preg_replace('/^(republik|kingdomof|republicof|the)|(republik)$/', '', $k)] ?? null;
    }

    /** Ähnlichster Ländername (Tippfehler), sonst null. */
    public function suggest(string $text): ?string
    {
        $k = $this->norm($text);
        if (strlen($k) < 3) {
            return null;
        }
        $best = null;
        $dist = 99;
        foreach (config('supplier.countries') as $de) {
            $d = levenshtein($k, $this->norm($de));
            if ($d < $dist) {
                [$best, $dist] = [$de, $d];
            }
        }

        return $dist <= max(1, (int) floor(strlen($k) / 4)) ? $best : null;
    }
}
