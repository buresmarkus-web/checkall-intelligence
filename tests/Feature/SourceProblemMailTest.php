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
}
