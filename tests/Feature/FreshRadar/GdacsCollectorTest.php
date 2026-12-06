<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GdacsCollectorTest extends TestCase
{
    use RefreshDatabase;

    private function feature(string $level, string $current, int $id = 1): array
    {
        return ['properties' => [
            'eventtype' => 'FL', 'eventid' => $id, 'alertlevel' => $level, 'iscurrent' => $current,
            'name' => 'Flood', 'todate' => now()->addDays(2)->toDateString().'T00:00:00',
            'affectedcountries' => [['iso2' => 'es', 'iso3' => 'ESP'], ['iso2' => 'MA', 'iso3' => 'MAR']],
        ]];
    }

    public function test_only_current_orange_and_red_events_are_stored_per_country(): void
    {
        Http::fake(['*gdacs.org*' => Http::response(['features' => [
            $this->feature('Red', 'true', 1),
            $this->feature('Orange', 'true', 2),
            $this->feature('Orange', 'false', 3),
            $this->feature('Green', 'true', 4),
        ]])]);

        $run = app(CollectorRunner::class)->run('gdacs');

        $this->assertSame('ok', $run->status);
        $this->assertSame(4, $run->records);
        $this->assertSame(2.0, Observation::where('subject_key', 'ES')->where('period', 'FL-1')->value('value'));
        $this->assertSame(1.0, Observation::where('subject_key', 'MA')->where('period', 'FL-2')->value('value'));
        $this->assertSame(0, Observation::where('period', 'FL-3')->count());
    }

    public function test_run_is_idempotent_and_ended_events_lose_validity(): void
    {
        Http::fake(['*gdacs.org*' => Http::sequence()
            ->push(['features' => [$this->feature('Red', 'true', 1)]])
            ->push(['features' => [$this->feature('Red', 'true', 1)]])
            ->push(['features' => []]),
        ]);
        $runner = app(CollectorRunner::class);

        $runner->run('gdacs');
        $runner->run('gdacs');
        $this->assertSame(2, Observation::count());

        $runner->run('gdacs'); // Ereignis nicht mehr gemeldet
        $this->assertSame('ok', SourceStatus::find('gdacs')->status);
        $this->assertTrue(Observation::first()->valid_until->isPast());
    }

    public function test_failure_is_a_visible_error_and_keeps_old_data_without_zero(): void
    {
        Http::fake(['*gdacs.org*' => Http::response('', 500)]);

        $run = app(CollectorRunner::class)->run('gdacs');

        $this->assertSame('error', $run->status);
        $this->assertStringContainsString('500', SourceStatus::find('gdacs')->last_error);
        $this->assertSame(0, Observation::count());
    }

    public function test_unexpected_format_is_an_error(): void
    {
        Http::fake(['*gdacs.org*' => Http::response(['foo' => 'bar'])]);

        $this->assertSame('error', app(CollectorRunner::class)->run('gdacs')->status);
    }

    public function test_command_skips_sources_that_are_not_due(): void
    {
        Http::fake(['*gdacs.org*' => Http::response(['features' => []])]);

        $this->artisan('freshradar:collect', ['source' => 'gdacs'])->assertSuccessful();
        $this->artisan('freshradar:collect', ['source' => 'gdacs'])->expectsOutputToContain('nicht fällig')->assertSuccessful();
    }
}
