<?php

namespace Tests\Feature\FreshRadar;

use App\Filament\Pages\Datenquellen;
use App\Models\User;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Services\Credentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CredentialsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'geheimer-test-key-98765';

    public function test_value_is_stored_encrypted_and_readable_only_through_the_service(): void
    {
        Credentials::set('eppo', self::SECRET);

        $raw = DB::table('fresh_credentials')->where('key', 'eppo')->value('value');
        $this->assertStringNotContainsString(self::SECRET, $raw);       // im Klartext nirgends in der Datenbank
        $this->assertSame(self::SECRET, Credentials::get('eppo'));
        $this->assertSame('admin', Credentials::origin('eppo'));
    }

    public function test_env_is_only_a_fallback_and_admin_value_wins(): void
    {
        config(['services.eppo.key' => 'aus-der-env-0001']);
        $this->assertSame('aus-der-env-0001', Credentials::get('eppo'));
        $this->assertSame('env', Credentials::origin('eppo'));

        Credentials::set('eppo', self::SECRET);
        $this->assertSame(self::SECRET, Credentials::get('eppo'));

        Credentials::forget('eppo');
        $this->assertSame('aus-der-env-0001', Credentials::get('eppo'));
    }

    public function test_secret_is_removed_from_error_texts_even_inside_urls(): void
    {
        Credentials::set('eppo', self::SECRET);

        $text = Credentials::redact('cURL error: https://data.eppo.int/api?authtoken='.self::SECRET.' und '.rawurlencode(self::SECRET));

        $this->assertStringNotContainsString(self::SECRET, $text);
        $this->assertStringContainsString('***', $text);
    }

    public function test_admin_can_enter_and_delete_a_secret_and_it_is_never_shown_again(): void
    {
        $user = User::factory()->create(['name' => 'Tester']);
        $this->actingAs($user);
        SourceStatus::syncWithConfig();

        $page = Livewire::test(Datenquellen::class)
            ->callTableAction('credential', 'eppo', data: ['secret' => self::SECRET])
            ->assertHasNoTableActionErrors();

        $this->assertSame(self::SECRET, Credentials::get('eppo'));
        $this->assertSame($user->id, Credentials::meta('eppo')->updated_by);

        $html = $this->get('/admin/datenquellen')->assertOk()->assertSee('Key hinterlegt')->assertSee('hinterlegt am')->getContent();
        $this->assertStringNotContainsString(self::SECRET, $html);
        $this->assertStringNotContainsString(self::SECRET, $page->html());

        Livewire::test(Datenquellen::class)->callTableAction('credential_delete', 'eppo');
        $this->assertNull(Credentials::meta('eppo'));
        $this->assertSame('missing', SourceStatus::keyState('eppo'));
    }

    public function test_empty_value_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        SourceStatus::syncWithConfig();

        Livewire::test(Datenquellen::class)
            ->callTableAction('credential', 'eppo', data: ['secret' => ''])
            ->assertHasTableActionErrors(['secret' => 'required']);
        $this->assertNull(Credentials::meta('eppo'));
    }

    public function test_collector_errors_do_not_leak_the_secret(): void
    {
        Credentials::set('eppo', self::SECRET);
        config(['freshradar.sources.leaky' => ['name' => 'x', 'collector' => LeakyCollector::class, 'cadence_minutes' => 60]]);

        $run = app(\App\Modules\FreshRadar\Collectors\CollectorRunner::class)->run('leaky');

        $this->assertSame('error', $run->status);
        $this->assertStringNotContainsString(self::SECRET, (string) $run->message);
        $this->assertStringNotContainsString(self::SECRET, (string) SourceStatus::find('leaky')->last_error);
    }
}

class LeakyCollector implements \App\Modules\FreshRadar\Collectors\Collector
{
    public function collect(): array
    {
        throw new \RuntimeException('Abruf fehlgeschlagen: https://example.test/x?authtoken=geheimer-test-key-98765');
    }
}
