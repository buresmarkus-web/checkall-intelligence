<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Risk\RiskEngine;
use App\Modules\FreshRadar\Services\Credentials;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EppoCollectorTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'eppo-test-key-4711';

    private function fakeApi(): void
    {
        $year = now()->year;
        Http::fake([
            '*rppo/9L/categorization' => Http::response([
                ['eppocode' => 'ERWIAM', 'qlist_label' => 'Emergency measures', 'year_add' => $year - 1],
                ['eppocode' => 'XYLEFA', 'qlist_label' => 'Quarantine pest', 'year_add' => 2000],
            ]),
            '*taxons/taxon/MABSD/pests' => Http::response([['eppocode' => 'ERWIAM', 'prefname' => 'Erwinia amylovora'], ['eppocode' => 'OTHER1', 'prefname' => 'Harmlos']]),
            '*taxons/taxon/*/pests' => Http::response([['eppocode' => 'XYLEFA', 'prefname' => 'Xylella fastidiosa']]),
        ]);
    }

    public function test_without_key_it_is_an_error_and_no_request_is_sent(): void
    {
        Http::fake();

        $run = app(CollectorRunner::class)->run('eppo');

        $this->assertSame('error', $run->status);
        $this->assertStringContainsString('Zugang', $run->message);
        Http::assertNothingSent();
    }

    public function test_key_is_sent_as_header_only_and_new_pests_are_counted_per_family(): void
    {
        Credentials::set('eppo', self::KEY);
        $this->fakeApi();

        $run = app(CollectorRunner::class)->run('eppo');

        $this->assertSame('ok', $run->status);
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-Api-Key', self::KEY) && ! str_contains($r->url(), self::KEY));
        $kern = Observation::where('subject_key', 'Kernobst')->first();
        $this->assertSame(1.0, $kern->value);                                  // Feuerbrand neu reguliert
        $this->assertSame(['Erwinia amylovora'], $kern->payload['new']);
        $this->assertSame(['Erwinia amylovora'], $kern->payload['emergency']);
        $this->assertSame(0.0, Observation::where('subject_key', 'Zitrus')->value('value'));   // Xylella seit 2000 gelistet = nicht neu: echte 0
    }

    public function test_rejected_key_gives_clear_error_without_leaking_it(): void
    {
        Credentials::set('eppo', self::KEY);
        Http::fake(['*' => Http::response('', 401)]);

        $run = app(CollectorRunner::class)->run('eppo');

        $this->assertSame('error', $run->status);
        $this->assertStringContainsString('Key prüfen', SourceStatus::find('eppo')->last_error);
        $this->assertStringNotContainsString(self::KEY, SourceStatus::find('eppo')->last_error);
    }

    public function test_a_failing_family_is_a_gap_not_zero(): void
    {
        Credentials::set('eppo', self::KEY);
        Http::fake([
            '*rppo/9L/categorization' => Http::response([['eppocode' => 'ERWIAM', 'qlist_label' => 'x', 'year_add' => now()->year]]),
            '*taxons/taxon/MABSD/pests' => Http::response('', 500),
            '*' => Http::response([]),
        ]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('eppo')->status);

        $gap = Observation::where('subject_key', 'Kernobst')->first();
        $this->assertSame('gap', $gap->status);
        $this->assertNull($gap->value);
    }

    public function test_quality_gets_eppo_surcharge_capped_and_stays_partial(): void
    {
        $cfg = config('freshradar_methodik');
        $in = [
            'key' => 'apfel', 'name' => 'Apfel', 'category' => 'obst', 'durability' => 'lang', 'storable' => true, 'season_status' => 'lager', 'group_position' => false,
            'alternatives' => 0, 'market_weight' => 3,
            'active' => ['type' => 'import', 'label' => 'x', 'country' => 'IT', 'country_name' => 'Italien', 'lat' => 46, 'lon' => 11, 'eu' => true],
            'weather' => ['severity' => 0], 'events' => ['red' => 0, 'orange' => 0, 'names' => []], 'hhi' => ['gap' => 'x'], 'hicp' => ['gap' => 'x'], 'fx' => ['na' => true], 'power' => ['gap' => 'x'],
            'eppo' => ['count' => 5, 'names' => ['A', 'B', 'C', 'D', 'E'], 'asof' => '06.12.2026'],
        ];

        $q = (new RiskEngine($cfg))->evaluate($in)['dimensions']['quality'];

        $this->assertSame(1.0, $q['score']);                                     // lang = 0 + EPPO gedeckelt auf 1,0
        $this->assertSame('partial', $q['status']);
        $this->assertStringContainsString('EPPO', $q['source']);

        $in['eppo'] = ['gap' => 'EPPO noch nicht abgerufen'];
        $q2 = (new RiskEngine($cfg))->evaluate($in)['dimensions']['quality'];
        $this->assertSame(0.0, $q2['score']);
        $this->assertStringContainsString('EPPO', implode(' ', $q2['missing']));
    }

    public function test_input_builder_maps_family_and_marks_uncovered_families_as_gap(): void
    {
        app(StammdatenImporter::class)->import();
        Credentials::set('eppo', self::KEY);
        $this->fakeApi();
        app(CollectorRunner::class)->run('eppo');

        $in = (new InputBuilder(config('freshradar_methodik')))->build();

        $this->assertSame(1, $in['apfel']['eppo']['count']);                     // Kernobst
        $this->assertArrayHasKey('gap', $in['banane']['eppo']);                  // Exotik: keine Leitpflanze
        $this->assertStringContainsString('nicht in der EPPO', $in['banane']['eppo']['gap']);
    }
}
