<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RasffCollectorTest extends TestCase
{
    use RefreshDatabase;

    private function item(int $id, string $daysAgo, string $iso): array
    {
        return ['notifId' => $id, 'reference' => "2026.$id", 'ecValidationDate' => now('UTC')->subDays((int) $daysAgo)->format('d-m-Y H:i:s'),
            'subject' => "Pesticide in goods from $iso", 'originCountries' => [['isoCode' => $iso, 'organizationName' => $iso]]];
    }

    public function test_counts_last_30_days_per_origin_country_and_stops_at_window_end(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*rasff*' => Http::sequence()
            ->push(['notifications' => [$this->item(1, '2', 'TR'), $this->item(2, '5', 'TR'), $this->item(3, '40', 'TR')]])   // 40 Tage alt: außerhalb, Abbruch
            ->push(['notifications' => [$this->item(1, '2', 'TR'), $this->item(4, '3', 'MA'), $this->item(9, '45', 'ES')]]),      // zweite Kategorie, Meldung 1 doppelt, letzte außerhalb
        ]);

        $run = app(CollectorRunner::class)->run('rasff');

        $this->assertSame('ok', $run->status);
        $this->assertSame(2.0, Observation::where('subject_key', 'TR')->value('value'));   // Meldung 1 nur einmal gezählt
        $this->assertSame(1.0, Observation::where('subject_key', 'MA')->value('value'));
        $this->assertSame(0.0, Observation::where('subject_key', 'ES')->value('value'));  // erreichbar, keine Meldung = echte 0
    }

    public function test_failure_of_one_category_is_an_error_not_partial_data(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*rasff*' => Http::sequence()->push(['notifications' => []])->push('', 500)]);

        $run = app(CollectorRunner::class)->run('rasff');

        $this->assertSame('error', $run->status);
        $this->assertSame(0, Observation::where('source_key', 'rasff')->count());
    }

    public function test_quality_gets_rasff_surcharge_from_active_origin_country(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*rasff*' => Http::sequence()->push(['notifications' => [
            $this->item(1, '1', 'TR'), $this->item(2, '1', 'TR'), $this->item(3, '1', 'TR'),
            $this->item(4, '1', 'TR'), $this->item(5, '1', 'TR'), $this->item(6, '1', 'TR'),
        ]])->push(['notifications' => []])->push(['notifications' => []])]);   // Kategorie 1: Seite 1 + leere Seite 2, Kategorie 2: leer
        app(CollectorRunner::class)->run('rasff');

        $in = (new InputBuilder(config('freshradar_methodik')))->build();

        $this->assertSame(6, $in['feige']['rasff']['count']);                       // Feige: Herkunft Türkei
        $q = (new \App\Modules\FreshRadar\Risk\RiskEngine(config('freshradar_methodik')))->evaluate($in['feige'])['dimensions']['quality'];
        $this->assertSame(2.5, $q['score']);                                         // Haltbarkeit kurz = 2, RASFF 6 × 0,1 gedeckelt auf 0,5
    }
}
