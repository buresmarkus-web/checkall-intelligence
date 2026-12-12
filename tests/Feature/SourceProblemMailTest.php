<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Services\SourceProblemMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SourceProblemMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_persistent_failure_is_mailed_once_a_day_to_admins_only(): void
    {
        Mail::fake();
        Cache::flush();
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'user']);
        SourceStatus::create(['key' => 'awattar', 'status' => 'error', 'last_ok_at' => now()->subDays(3)]);

        $m = app(SourceProblemMailer::class);
        $this->assertSame(1, $m->run());
        $this->assertSame(0, $m->run(), 'am selben Tag keine zweite Meldung');
        Mail::assertSent(SimpleMail::class, fn ($mail) => $mail->hasTo($admin->email) && count($mail->to) === 1);
    }

    public function test_single_recent_failure_and_healthy_sources_are_not_mailed(): void
    {
        Mail::fake();
        Cache::flush();
        User::factory()->create(['role' => 'admin']);
        SourceStatus::create(['key' => 'awattar', 'status' => 'error', 'last_ok_at' => now()->subMinutes(10)]);   // kurzer Ausfall
        SourceStatus::create(['key' => 'gdacs', 'status' => 'ok', 'last_ok_at' => now()]);
        $this->assertSame(0, app(SourceProblemMailer::class)->run());
        Mail::assertNothingSent();
    }

    public function test_mail_names_the_error_text_of_a_persistently_failing_source(): void
    {
        SourceStatus::create(['key' => 'awattar', 'status' => 'error', 'last_ok_at' => now()->subDays(1), 'last_error' => 'GDACS: HTTP 503']);
        $p = app(SourceProblemMailer::class)->problems();
        $this->assertStringContainsString('Fehler: GDACS: HTTP 503', $p[0]['why']);
    }

    public function test_unreliable_hint_source_is_only_reported_after_a_full_day(): void
    {
        SourceStatus::create(['key' => 'gdelt_news', 'status' => 'error', 'last_ok_at' => now()->subHours(10), 'last_error' => 'timeout']);
        $this->assertSame([], app(SourceProblemMailer::class)->problems(), '10 Stunden ohne Erfolg: noch keine Meldung');
        SourceStatus::where('key', 'gdelt_news')->update(['last_ok_at' => now()->subHours(30)]);
        $this->assertCount(1, app(SourceProblemMailer::class)->problems());
    }
}
