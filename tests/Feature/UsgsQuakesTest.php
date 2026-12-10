<?php

namespace Tests\Feature;

use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Collectors\UsgsQuakesCollector;
use App\Modules\SupplierRadar\Risk\SupplierEngine;
use App\Modules\SupplierRadar\Services\SupplierAssessment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UsgsQuakesTest extends TestCase
{
    use RefreshDatabase;

    private function feed(): array
    {
        $f = fn ($mag, $place, $type = 'earthquake') => ['properties' => ['mag' => $mag, 'place' => $place, 'type' => $type, 'time' => now()->subDay()->getTimestampMs()]];

        return ['features' => [
            $f(5.2, '12 km S of Tokyo, Japan'), $f(6.3, '40 km E of Osaka, Japan'), $f(5.0, '90 km W of Arica, Chile'), $f(5.9, 'Fiji region'),
            $f(5.1, '10 km N of Cantil, California'), $f(7.0, '5 km N of Nowhere, Atlantis'), $f(5.0, '3 km N of Quarry, Japan', 'quarry blast'),
        ]];
    }

    public function test_collector_keeps_the_strongest_quake_per_country_and_skips_unassignable_ones(): void
    {
        Http::fake(['*usgs.gov*' => Http::response($this->feed())]);
        $rows = collect((new UsgsQuakesCollector)->collect())->keyBy('subject_key');
        $this->assertSame(6.3, $rows['JP']['value']);
        $this->assertSame(2, $rows['JP']['payload']['count'], 'Sprengungen zählen nicht');
        $this->assertSame('Osaka, Japan', $rows['JP']['payload']['place']);
        $this->assertSame(5.0, $rows['CL']['value']);
        $this->assertSame(5.1, $rows['US']['value'], 'US-Bundesstaaten zählen zu den USA');
        $this->assertCount(3, $rows, 'Beben ohne Landbezug (Fiji region, Atlantis) werden keinem Land zugeordnet');
    }

    public function test_collector_fails_visibly_on_a_bad_source(): void
    {
        Http::fake(['*usgs.gov*' => Http::response('x', 503)]);
        $this->expectExceptionMessage('USGS');
        (new UsgsQuakesCollector)->collect();
    }

    public function test_engine_scores_quakes_by_magnitude_and_names_them_in_the_text(): void
    {
        $e = new SupplierEngine(config('supplierradar_methodik'));
        $base = ['gdacs' => ['level' => 0, 'events' => []], 'meteoalarm' => 0];
        $pts = fn ($mag) => $e->assess($base + ['quake' => ['mag' => $mag, 'place' => 'Osaka, Japan']])['dimensions'][0];
        $this->assertSame(0, $pts(5.0)['score']);
        $this->assertSame(1, $pts(5.6)['score']);
        $this->assertSame(2, $pts(6.1)['score']);
        $this->assertSame(3, $pts(6.8)['score']);
        $this->assertStringContainsString('Erdbeben der letzten 7 Tage: Stärke 6,8 (Osaka, Japan)', $pts(6.8)['text']);
        $this->assertSame(0, $e->assess($base + ['quake' => null])['dimensions'][0]['score'], 'Quelle nicht abrufbar: nur GDACS zählt, keine Erfindung');
        $this->assertSame('1.2.0', $e->assess($base)['methodology']);
    }

    public function test_board_reads_quakes_only_while_the_source_is_fresh_and_world_matches(): void
    {
        $mk = fn () => Observation::create(['market' => 'EU', 'source_key' => 'usgs_quakes', 'subject_type' => 'country', 'subject_key' => 'JP', 'metric' => 'quake_max_mag', 'period' => 'week', 'value' => 6.4,
            'status' => 'ok', 'payload' => ['place' => 'Osaka, Japan'], 'fetched_at' => now(), 'valid_until' => now()->addHours(2)]);
        $mk();
        SourceStatus::syncWithConfig();
        $a = app(SupplierAssessment::class);
        $this->assertNull($a->input('JP')['quake'], 'ohne erfolgreichen Abruf keine Aussage');
        SourceStatus::where('key', 'usgs_quakes')->update(['last_ok_at' => now()]);
        $a2 = new SupplierAssessment(new \App\Modules\SupplierRadar\Services\SupplierBoard);
        $this->assertSame(6.4, $a2->input('JP')['quake']['mag']);
        $this->assertSame(0.0, $a2->input('AT')['quake']['mag'], 'Quelle frisch, kein Beben im Land: 0');
        $w = collect($a2->world())->keyBy('iso');
        $this->assertContains('Erdbeben', array_map(fn ($d) => str_contains($d['text'], 'Erdbeben') ? 'Erdbeben' : '', $w['JP']['dimensions']));
    }
}
