<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Risk\LogisticsEngine;
use App\Modules\LogisticsRadar\Services\LogisticsAssessment;
use App\Modules\LogisticsRadar\Services\LogisticsNodes;
use App\Modules\LogisticsRadar\Services\LogisticsRouteAssessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsRouteCountryTest extends TestCase
{
    use RefreshDatabase;

    private function countries(): void
    {
        $mk = fn ($src, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => 'country', 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        foreach (['DE' => [0, 0.6], 'AT' => [0, 0.7], 'BD' => [3, -1.4]] as $c => [$w, $pv]) {
            $mk('travel_warnings', $c, 'travel_warning', $w);
            $mk('governance_wgi', $c, 'political_stability', $pv, ['year' => 2024]);
            $mk('sanctions_eu', $c, 'sanctions_regime', 0, ['entries' => 0, 'programmes' => []]);
        }
        SourceStatus::syncWithConfig();
    }

    private function assess(LogisticsRoute $r, array $lage): array
    {
        return app(LogisticsRouteAssessor::class)->one($r, $lage, app(LogisticsNodes::class)->all());
    }

    private function route(array $a = []): LogisticsRoute
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);

        return LogisticsRoute::create($a + ['user_id' => $u->id, 'name' => 'R', 'mode' => 'strasse', 'nodes' => [], 'importance' => 'mid', 'from_country' => 'DE', 'to_country' => 'AT']);
    }

    private function lage(string $level = 'stable'): array
    {
        return ['modes' => ['strasse' => ['name' => 'Straße (Lkw)', 'level' => $level, 'headline' => 'Lage Straße', 'urgency' => 'normal'], 'see' => ['name' => 'See', 'level' => $level, 'headline' => 'Lage See', 'urgency' => 'normal']]];
    }

    public function test_methodology_version_and_mapping_are_versioned_config(): void
    {
        $this->assertSame('1.5.0', config('logisticsradar_methodik.version'));
        $this->assertSame(['ok', 'watch', 'high', 'crit', 'gap'], array_values(config('logisticsradar_methodik.country_nodes')));
    }

    public function test_a_risky_destination_country_raises_the_route_and_is_named(): void
    {
        $this->countries();
        $r = $this->assess($this->route(['to_country' => 'BD']), $this->lage('stable'));
        $this->assertContains($r['level'], ['elevated', 'critical']);
        $this->assertStringContainsString('Bangladesch (Ziel)', implode(' ', $r['reasons']));
        $this->assertContains('Bangladesch (Ziel)', array_column($r['nodes'], 'name'));
    }

    public function test_calm_countries_do_not_change_a_calm_route_and_same_country_counts_once(): void
    {
        $this->countries();
        $r = $this->assess($this->route(), $this->lage('stable'));
        $this->assertSame('stable', $r['level']);
        $same = $this->assess($this->route(['to_country' => 'DE']), $this->lage('stable'));
        $this->assertCount(1, $same['nodes']);
        $this->assertSame('Deutschland (Start und Ziel)', $same['nodes'][0]['name']);
    }

    public function test_missing_country_data_is_a_named_gap_never_calm(): void
    {
        $this->countries();
        $r = $this->assess($this->route(['to_country' => 'LK']), $this->lage('stable'));   // Sri Lanka: keine Daten
        $this->assertContains('Sri Lanka (Ziel)', $r['gaps']);
        $this->assertSame('stable', $r['level'], 'ein Datenloch macht die Strecke nicht schlechter, bleibt aber benannt');
    }

    public function test_calm_countries_alone_never_make_an_all_clear_when_the_mode_itself_is_unclear(): void
    {
        $this->countries();
        $r = $this->assess($this->route(), $this->lage('unclear'));
        $this->assertSame('unclear', $r['level']);
        $bad = $this->assess($this->route(['to_country' => 'BD']), $this->lage('unclear'));
        $this->assertContains($bad['level'], ['elevated', 'critical'], 'schlechte Länderlage zählt auch dann');
    }

    public function test_routes_without_start_and_destination_behave_as_before(): void
    {
        $this->countries();
        $r = $this->assess($this->route(['from_country' => null, 'to_country' => null]), $this->lage('stable'));
        $this->assertSame('stable', $r['level']);
        $this->assertSame([], $r['nodes']);
    }

    public function test_page_explains_the_rule_and_names_the_sources(): void
    {
        $this->countries();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nach Dhaka', 'mode' => 'see', 'nodes' => [], 'importance' => 'high', 'from_country' => 'DE', 'to_country' => 'BD']);
        $this->actingAs($u)->get('/app/logistik/routen')->assertOk()->assertSee('Bangladesch (Ziel)', false);
        $this->get('/app/logistik/erklaerung')->assertOk()->assertSee('Start und Ziel')->assertSee('Methodik 1.5.0');
        $this->get('/app/logistik')->assertOk()->assertSee('Auswärtiges Amt');
        $this->get('/app/hilfe')->assertOk()->assertSee('Start und Ziel');
    }
}
