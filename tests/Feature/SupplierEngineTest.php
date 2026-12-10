<?php

namespace Tests\Feature;

use App\Modules\SupplierRadar\Risk\SupplierEngine;
use Tests\TestCase;

class SupplierEngineTest extends TestCase
{
    private function e(): SupplierEngine
    {
        return new SupplierEngine(config('supplierradar_methodik'));
    }

    private function calm(): array
    {
        return ['gdacs' => ['level' => 0, 'events' => []], 'meteoalarm' => 0, 'travel' => 0, 'pv' => ['value' => 0.8, 'year' => 2024], 'governance' => ['rule_of_law' => 0.9, 'corruption_control' => 0.8, 'year' => 2024], 'sanctions' => ['regime' => false, 'entries' => 0]];
    }

    public function test_calm_country_is_stable_and_every_dimension_has_a_text(): void
    {
        $r = $this->e()->assess($this->calm());
        $this->assertSame('stable', $r['level']);
        $this->assertSame(0, $r['score']);
        $this->assertSame(13, $r['max']);
        $this->assertSame('normal', $r['urgency']);
        $this->assertCount(5, $r['dimensions']);
    }

    public function test_risky_country_is_critical_and_keeps_the_reasons(): void
    {
        $r = $this->e()->assess(['gdacs' => ['level' => 3, 'events' => ['Flut in X']], 'meteoalarm' => null, 'travel' => 3, 'pv' => ['value' => -1.4, 'year' => 2024], 'sanctions' => ['regime' => false, 'entries' => 0]], 'high');
        $this->assertSame('critical', $r['level']);   // (3+3+2+0)/11 = 0,73
        $this->assertSame('now', $r['urgency']);
        $this->assertStringContainsString('Reisewarnung', $r['headline']);
        $this->assertStringContainsString('Flut in X', $r['headline']);
        $this->assertStringContainsString('Land nicht abgedeckt', $r['dimensions'][0]['text'], 'Land ohne Wetterwarnungs-Feed: genannt, nicht „keine Warnung“');
    }

    public function test_missing_data_is_unclear_never_calm_and_gaps_are_named(): void
    {
        $r = $this->e()->assess(['gdacs' => null, 'meteoalarm' => null, 'travel' => null, 'pv' => ['value' => 0.5, 'year' => 2024], 'sanctions' => null]);
        $this->assertSame('unclear', $r['level']);   // nur 1 Dimension mit Daten
        $this->assertSame('data', $r['urgency']);
        $this->assertCount(4, $r['gaps']);
        $this->assertSame(4, $r['missing']);
    }

    public function test_sanctions_regime_counts_on_country_level_with_the_screening_disclaimer(): void
    {
        $in = $this->calm();
        $in['sanctions'] = ['regime' => true, 'entries' => 3936];
        $r = $this->e()->assess($in);
        $this->assertSame(3, $r['dimensions'][4]['score']);
        $this->assertStringContainsString('kein Compliance-Screening', $r['dimensions'][4]['text']);
        $this->assertStringContainsString('3.936', $r['dimensions'][4]['text']);
    }

    public function test_replacement_lowers_the_urgency_by_one_step_and_says_so(): void
    {
        $in = $this->calm();
        $in['travel'] = 3;
        $in['gdacs'] = ['level' => 3, 'events' => []];
        $in['pv'] = ['value' => -1.2, 'year' => 2024];
        $without = $this->e()->assess($in, 'high', false);
        $with = $this->e()->assess($in, 'high', true);
        $this->assertSame($without['level'], $with['level']);
        $this->assertSame('now', $without['urgency']);
        $this->assertSame('high', $with['urgency']);
        $this->assertTrue($with['replacement_lowered']);
        $this->assertFalse($without['replacement_lowered']);
        $this->assertSame('data', $this->e()->assess(['gdacs' => null, 'travel' => null], 'mid', true)['urgency'], 'Datenlage prüfen wird durch Ersatz nicht kleiner');
    }

    public function test_rule_of_law_and_corruption_use_the_mean_and_name_a_gap(): void
    {
        $at = fn (float $rl, float $cc) => $this->e()->assess(['governance' => ['rule_of_law' => $rl, 'corruption_control' => $cc, 'year' => 2024]] + $this->calm())['dimensions'][3];
        $this->assertSame(0, $at(0.2, -0.4)['score']);
        $this->assertSame(1, $at(-0.4, -0.6)['score']);
        $this->assertSame(2, $at(-1.2, -0.9)['score']);
        $this->assertStringContainsString('Korruptionskontrolle', $at(0, 0)['text']);
        $gap = $this->e()->assess(['governance' => null] + $this->calm());
        $this->assertNull($gap['dimensions'][3]['score']);
        $this->assertSame('1.2.0', $gap['methodology']);
    }

    public function test_stability_thresholds(): void
    {
        $at = fn (float $v) => $this->e()->assess($this->calm() + [], 'mid')['dimensions'][2]['score'] === 0 ? $this->e()->assess(['pv' => ['value' => $v, 'year' => 2024]] + $this->calm())['dimensions'][2]['score'] : null;
        $this->assertSame(0, $at(0.2));
        $this->assertSame(0, $at(-0.4));
        $this->assertSame(1, $at(-0.5));
        $this->assertSame(1, $at(-0.9));
        $this->assertSame(2, $at(-1.0));
    }
}
