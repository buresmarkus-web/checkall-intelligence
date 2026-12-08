<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Region;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Importiert die Stammdaten aus database/data/freshradar (idempotent, mehrfach ausführbar).
 * Fehlt ein Wert in den Quelldaten, bleibt er NULL – es wird nichts ergänzt oder geschätzt.
 */
class StammdatenImporter
{
    public function __construct(private string $dir = '') 
    {
        $this->dir = $dir ?: database_path('data/freshradar');
    }

    /** @return array{countries:int,regions:int,products:int,alternatives:int} */
    public function import(): array
    {
        return DB::transaction(function () {
            $countries = $this->countries();
            $nameToIso = Country::pluck('iso2', 'name_de')->all();
            $regions = 0;
            $products = 0;
            $alts = 0;

            $hs = $this->load('hs_codes_map');
            $culture = $this->load('kulturcode_map');
            $icons = $this->load('icons_map');
            $dg = $this->load('dg_agri_produkt_map');
            $conc = $this->load('lieferkonzentration_map');
            $labour = $this->load('arbeitsintensitaet_map');
            $alternatives = $this->load('alternativen_map');
            $familyOf = [];
            foreach ($this->load('familien') as $family => $ids) {
                foreach ($ids as $id) {
                    $familyOf[$id] = $family;
                }
            }

            $marketNames = [];
            foreach ($this->load('sortennamen_markt') as $market => $map) {
                if (is_array($map)) {
                    foreach ($map as $id => $name) {
                        $marketNames[$id][$market] = $name;
                    }
                }
            }

            // Heimischer Anbau je Markt außerhalb Österreichs (Entwurf der Stammdaten, siehe anbau_markt.json)
            $domesticRegions = [];
            foreach ($this->load('anbau_markt') as $market => $map) {
                if (! is_array($map)) {
                    continue;
                }
                foreach ($map as $id => $r) {
                    $domesticRegions[$id][$market] = $this->region($r, 'anbau_'.strtolower($market), $nameToIso, true)->id;
                }
            }

            foreach ($this->load('produkte') as $p) {
                $key = $p['id'];
                $at = $p['region_at'] ? $this->region($p['region_at'] + ['land' => 'Österreich'], 'anbau_at', $nameToIso, true) : null;
                $imp = $this->importRegion($p['region_import'], $nameToIso);
                $h = $hs[$key] ?? [];

                $product = Product::updateOrCreate(['key' => $key], [
                    'name_de' => $p['name'],
                    'names' => $marketNames[$key] ?? null,
                    'domestic' => $domesticRegions[$key] ?? null,
                    'hs_code' => $h['code'] ?? null,
                    'is_group_position' => (bool) ($h['sammelposition'] ?? false),
                    'hs_note' => $h['hinweis'] ?? null,
                    'category' => $p['kategorie'],
                    'family' => $familyOf[$key] ?? null,
                    'durability' => $p['haltbarkeit'],
                    'storable' => (bool) $p['lagerware'],
                    'season_months' => $p['at_saison'],
                    'region_at_id' => $at?->id,
                    'region_import_id' => $imp?->id,
                    'culture_code' => $culture[$key] ?? null,
                    'icon' => $icons[$key] ?? null,
                    'dg_agri_name' => $dg[$key] ?? null,
                    'active' => true,
                    'editorial' => array_filter([
                        'supply_concentration' => $conc[$key] ?? null,
                        'labour_intensity' => $labour[$key] ?? null,
                    ]),
                ]);
                $products++;

                $ids = [];
                foreach ($alternatives[$key] ?? [] as $a) {
                    $ids[] = $this->region($a, 'alternative', $nameToIso, (bool) $a['eu'])->id;
                    $alts++;
                }
                $product->alternatives()->sync($ids);
            }

            return ['countries' => $countries, 'regions' => Region::count(), 'products' => $products, 'alternatives' => $alts];
        });
    }

    private function countries(): int
    {
        $currency = $this->load('waehrung_map');
        $risk = $this->load('laenderrisiko_referenz');
        $n = 0;
        foreach ($this->load('land_codes_map') as $name => $c) {
            if (empty($c['iso2'])) {
                continue; // Platzhalter „—“
            }
            Country::updateOrCreate(['iso2' => $c['iso2']], [
                'iso3' => $c['iso3'], 'name_de' => $name, 'name_en' => $c['en'],
                'meteoalarm_slug' => $c['meteoalarm'],
                'currency' => $currency[$name] ?? null,
                'risk_level' => $risk[$name]['stufe'] ?? null,
                'risk_note' => $risk[$name]['begruendung'] ?? null,
            ]);
            $n++;
        }

        return $n;
    }

    /** Holunder hat keine Importherkunft („—“): dann keine Region, keine erfundene. */
    private function importRegion(array $r, array $nameToIso): ?Region
    {
        return ($r['land'] ?? '—') === '—' ? null : $this->region($r, 'import', $nameToIso, (bool) $r['eu']);
    }

    private function region(array $r, string $type, array $nameToIso, bool $eu): Region
    {
        $iso = $nameToIso[$r['land']] ?? throw new RuntimeException("Land ohne Code: {$r['land']}");

        return Region::updateOrCreate(['label' => $r['label'], 'type' => $type], [
            'country_iso2' => $iso, 'lat' => $r['lat'], 'lon' => $r['lon'], 'eu' => $eu,
        ]);
    }

    private function load(string $name): array
    {
        $file = "{$this->dir}/$name.json";
        $data = json_decode((string) @file_get_contents($file), true);
        if (! is_array($data)) {
            throw new RuntimeException("Stammdatei fehlt oder ist ungültig: $name.json");
        }

        return $data;
    }
}
