<?php

namespace Tests\Feature;

use App\Modules\FreshRadar\Services\Credentials;
use App\Modules\SupplierRadar\Collectors\GovernanceCollector;
use App\Modules\SupplierRadar\Collectors\SanctionsCollector;
use App\Modules\SupplierRadar\Collectors\TravelWarningsCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupplierCollectorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_travel_warnings_map_flags_to_levels_and_reject_an_incomplete_source(): void
    {
        $items = [];
        foreach (range(1, 120) as $i) {
            $items["id$i"] = ['countryCode' => sprintf('%s%s', chr(65 + intdiv($i, 26) % 26), chr(65 + $i % 26)), 'countryName' => "Land $i", 'warning' => 'False', 'partialWarning' => 'False', 'situationWarning' => 'False', 'situationPartWarning' => 'False', 'effective' => 1787577300];
        }
        $items['id7']['warning'] = 'True';
        $items['id8']['partialWarning'] = 'True';
        $items['id9']['situationPartWarning'] = 'True';
        Http::fake(['*travelwarning*' => Http::response(['response' => ['lastModified' => 1] + $items])]);
        $rows = collect((new TravelWarningsCollector)->collect());
        $this->assertSame(3.0, $rows->firstWhere('subject_key', $items['id7']['countryCode'])['value']);
        $this->assertSame(2.0, $rows->firstWhere('subject_key', $items['id8']['countryCode'])['value']);
        $this->assertSame(1.0, $rows->firstWhere('subject_key', $items['id9']['countryCode'])['value']);
        $this->assertSame(0.0, $rows->firstWhere('subject_key', $items['id1']['countryCode'])['value']);
    }

    public function test_travel_warnings_reject_an_incomplete_source(): void
    {
        Http::fake(['*travelwarning*' => Http::response(['response' => ['x' => ['countryCode' => 'AT', 'countryName' => 'Österreich']]])]);
        $this->expectExceptionMessage('unvollständig');
        (new TravelWarningsCollector)->collect();
    }

    public function test_governance_takes_the_latest_year_names_gaps_and_keeps_optional_indicators_optional(): void
    {
        $recs = [];
        foreach (array_slice(array_keys(config('supplier.countries')), 0, 40) as $c) {
            $recs[] = ['country' => ['id' => $c], 'date' => '2023', 'value' => 0.5];
            $recs[] = ['country' => ['id' => $c], 'date' => '2024', 'value' => 0.7];
        }
        $recs[] = ['country' => ['id' => 'ZH'], 'date' => '2024', 'value' => 9.9];   // Aggregat, kein Land der Liste
        Http::fake(function ($req) use ($recs) {
            return str_contains($req->url(), 'LP.LPI') ? Http::response('', 500) : Http::response([['page' => 1], $recs]);
        });
        $rows = collect((new GovernanceCollector)->collect());
        $pv = $rows->where('metric', 'political_stability')->keyBy('subject_key');
        $this->assertSame(0.7, $pv['AT']['value']);
        $this->assertSame('2024', $pv['AT']['period']);
        $this->assertSame('gap', $pv[array_keys(config('supplier.countries'))[50]]['status'], 'ohne Wert: Lücke, nicht 0');
        $this->assertNotNull($rows->where('metric', 'rule_of_law')->keyBy('subject_key')['AT']['value']);
        $lpi = $rows->where('metric', 'lpi')->keyBy('subject_key');
        $this->assertSame('gap', $lpi['AT']['status'], 'der Logistikindex ist freiwillig: Ausfall = Lücke, kein Abbruch');
        $this->assertStringContainsString('Abruf fehlgeschlagen', $lpi['AT']['gap_reason']);
        $this->assertArrayNotHasKey('ZH', $pv->all());
    }

    public function test_sanctions_need_a_credential_and_map_programmes_to_countries_without_screening(): void
    {
        $this->expectException(\RuntimeException::class);
        try {
            (new SanctionsCollector)->collect();
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Zugang', $e->getMessage());
            Credentials::set('eu_sanctions', 'test-wert-123');
            $reg = fn ($p, $n) => str_repeat('<sanctionEntity><regulation programme="'.$p.'"/></sanctionEntity>', $n);
            Http::fake(['*fsd*' => Http::response('<?xml version="1.0"?><export>'.$reg('IRN', 400).$reg('SYR', 150).$reg('HR', 100).'</export>')]);
            $rows = collect((new SanctionsCollector)->collect())->keyBy('subject_key');
            $this->assertSame(1.0, $rows['IR']['value']);
            $this->assertSame(400, $rows['IR']['payload']['entries']);
            $this->assertSame(1.0, $rows['SY']['value'], 'Land auch ohne Eintrag in der Auswahlliste');
            $this->assertSame(0.0, $rows['AT']['value']);
            $this->assertArrayNotHasKey('HR', $rows['AT']['payload']['programmes'], 'Programme ohne Länderbezug zählen nicht');
            Http::assertSent(fn ($r) => str_contains($r->url(), 'token=test-wert-123'));
            throw new \RuntimeException('ok');
        }
    }
}
