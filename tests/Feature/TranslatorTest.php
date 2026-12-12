<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Translation;
use App\Models\User;
use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Services\Credentials;
use App\Support\Translator;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslatorTest extends TestCase
{
    use RefreshDatabase;

    private array $sent = [];

    private function mockApi(array $enByDe, int $in = 500, int $out = 100): void
    {
        $respond = function ($request) use ($enByDe, $in, $out) {
            $body = json_decode((string) $request->getBody(), true);
            $items = json_decode($body['messages'][0]['content'], true);
            $res = [];
            foreach ($items as $it) {
                $res[] = ['id' => $it['id'], 'en' => $enByDe[$it['de']] ?? $it['de']];
            }

            return new Response(200, ['Content-Type' => 'application/json'], json_encode(['id' => 'msg_x', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
                'content' => [['type' => 'tool_use', 'id' => 'toolu_x', 'name' => 'liefere_uebersetzung', 'input' => ['items' => $res]]], 'stop_reason' => 'tool_use', 'stop_sequence' => null,
                'usage' => ['input_tokens' => $in, 'output_tokens' => $out]]));
        };
        $stack = HandlerStack::create(new MockHandler(array_fill(0, 300, $respond)));
        $stack->push(Middleware::history($this->sent));
        $this->app->bind(AiGateway::class, fn () => new AiGateway(new Guzzle(['handler' => $stack])));
        Credentials::set('anthropic', 'sk-ant-test-geheim-7777');
    }

    public function test_numbers_are_normalised_and_localised(): void
    {
        [$tpl, $nums] = Translator::normalize('Preis +8,2 % zum Vormonat (1.234,5 t, 08.12.2026, 12)');
        $this->assertSame('Preis +{1} % zum Vormonat ({2} t, {3}, {4})', $tpl);
        $this->assertSame('Price +8.2 % ... (1,234.5 t, 08.12.2026, 12)', Translator::restore('Price +{1} % ... ({2} t, {3}, {4})', $nums));
    }

    public function test_dictionary_texts_need_no_ai(): void
    {
        $html = '<html><body><h1>Die Radare.</h1><p title="Zugang anfragen">Zugang anfragen</p></body></html>';
        $out = app(Translator::class)->translateHtml($html);   // ohne Zugang zur KI
        $this->assertStringContainsString('<h1>The radars.</h1>', $out);
        $this->assertStringContainsString('title="Request access">Request access<', $out);
    }

    public function test_unknown_text_is_translated_once_stored_and_reused(): void
    {
        $this->mockApi(['Erdbeeren sind knapp.' => 'Strawberries are scarce.']);
        $t = app(Translator::class);
        $out = $t->translateHtml('<p>Erdbeeren sind knapp.</p>');
        $this->assertSame('<p>Strawberries are scarce.</p>', $out);
        $this->assertSame(1, Translation::count());
        $this->assertCount(1, $this->sent);

        $again = $t->translateHtml('<div><b>Erdbeeren sind knapp.</b></div>');
        $this->assertStringContainsString('Strawberries are scarce.', $again);
        $this->assertCount(1, $this->sent, 'aus dem Speicher, keine zweite Anfrage');
        $this->assertGreaterThan(0, Translator::spentToday());
    }

    public function test_numbers_inside_sentences_share_one_stored_translation(): void
    {
        $this->mockApi(['Preis +{1} % zum Vormonat' => 'Price +{1} % vs. last month']);
        $t = app(Translator::class);
        $this->assertStringContainsString('Price +8.2 % vs. last month', $t->translateHtml('<p>Preis +8,2 % zum Vormonat</p>'));
        $this->assertStringContainsString('Price +12.5 % vs. last month', $t->translateHtml('<p>Preis +12,5 % zum Vormonat</p>'));
        $this->assertSame(1, Translation::count());
        $this->assertCount(1, $this->sent);
    }

    public function test_translation_with_missing_placeholder_is_rejected_and_text_stays_german(): void
    {
        $this->mockApi(['Preis +{1} % zum Vormonat' => 'Price rose last month']);
        $out = app(Translator::class)->translateHtml('<p>Preis +8,2 % zum Vormonat</p>');
        $this->assertStringContainsString('Preis +8,2 % zum Vormonat', $out);
        $this->assertSame(0, Translation::count());
    }

    public function test_budget_and_switch_stop_the_ai(): void
    {
        $this->mockApi(['Hallo Welt.' => 'Hello world.']);
        PlatformSetting::put('translate_spend_'.now('Europe/Vienna')->format('Y-m-d'), '1.5');
        $this->assertStringContainsString('Hallo Welt.', app(Translator::class)->translateHtml('<p>Hallo Welt.</p>'));
        $this->assertCount(0, $this->sent, 'Tagesbudget erreicht');

        PlatformSetting::put('translate_spend_'.now('Europe/Vienna')->format('Y-m-d'), '0');
        PlatformSetting::put('translate_enabled', '0');
        $this->assertStringContainsString('Hallo Welt.', app(Translator::class)->translateHtml('<p>Hallo Welt.</p>'));
        $this->assertCount(0, $this->sent, 'ausgeschaltet');
    }

    public function test_manual_corrections_win_and_scripts_are_untouched(): void
    {
        Translation::create(['hash' => sha1('Gute Lage'), 'de' => 'Gute Lage', 'en' => 'Good outlook', 'manual' => true]);
        $html = '<script>var x = "Gute Lage";</script><p>Gute Lage</p><style>.a{content:"Gute Lage"}</style>';
        $out = app(Translator::class)->translateHtml($html);
        $this->assertStringContainsString('<script>var x = "Gute Lage";</script>', $out);
        $this->assertStringContainsString('<p>Good outlook</p>', $out);
        $this->assertStringContainsString('.a{content:"Gute Lage"}', $out);
    }

    public function test_english_pages_are_translated_but_admin_and_german_pages_are_not(): void
    {
        $this->mockApi([]);
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity']]);
        $this->actingAs($u);
        $this->get('/app/rohstoffe')->assertSee('Heute · Rohstoffe');   // Deutsch bleibt Deutsch
        $this->withSession(['locale' => 'en'])->get('/app/rohstoffe')->assertOk()->assertSee('Today · Commodities')->assertDontSee('Heute · Rohstoffe');

        $this->actingAs(User::factory()->create());
        $this->withSession(['locale' => 'en'])->get('/admin')->assertOk()->assertSee('Steuerzentrale');   // Admin bleibt deutsch
    }

    public function test_switching_language_remembers_it_for_mails(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        $this->actingAs($u)->get('/sprache/en')->assertRedirect();
        $this->assertSame('en', $u->fresh()->locale);
        $this->get('/sprache/de');
        $this->assertSame('de', $u->fresh()->locale);
    }

    public function test_pre_translation_command_fills_the_store_for_the_customer_pages_and_stays_within_budget(): void
    {
        $this->mockApi(['Beispielsatz zur Prüfung.' => 'Example sentence for checking.']);
        User::factory()->create();
        \App\Modules\FreshRadar\Models\Observation::create(['market' => 'EU', 'source_key' => 'x', 'subject_type' => 't', 'subject_key' => 'k', 'metric' => 'm', 'period' => 'p', 'value' => 1, 'status' => 'ok', 'fetched_at' => now()]);
        $this->artisan('freshradar:uebersetzen', ['--durchgaenge' => 2])->expectsOutputToContain('Fertig:')->assertSuccessful();
        $this->assertGreaterThan(0, Translation::count());   // z. B. Seitentitel und Menütexte, die nicht im Wörterbuch stehen
        $count = Translation::count();
        $this->artisan('freshradar:uebersetzen', ['--durchgaenge' => 1])->assertSuccessful();
        $this->assertSame($count, Translation::count(), 'zweiter Lauf: alles schon gespeichert');

        PlatformSetting::put('translate_enabled', '0');
        $this->artisan('freshradar:uebersetzen')->expectsOutputToContain('ausgeschaltet')->assertSuccessful();
    }

    public function test_admin_translation_page_and_correction(): void
    {
        $this->actingAs(User::factory()->create());
        $row = Translation::create(['hash' => sha1('Neue Lage {1}'), 'de' => 'Neue Lage {1}', 'en' => 'New situation {1}']);
        $this->get('/admin/translations')->assertOk()->assertSee('Übersetzung ins Englische')->assertSee('New situation {1}');
        \Livewire\Livewire::test(\App\Filament\Resources\Translations\Pages\ListTranslations::class)->call('toggle');
        $this->assertSame('0', PlatformSetting::get('translate_enabled'));
        \Livewire\Livewire::test(\App\Filament\Resources\Translations\Pages\ListTranslations::class)
            ->callTableAction('edit', $row, ['en' => 'Fresh outlook {1}'])->assertHasNoTableActionErrors();
        $this->assertSame('Fresh outlook {1}', $row->fresh()->en);
        $this->assertTrue($row->fresh()->manual);
        \Livewire\Livewire::test(\App\Filament\Resources\Translations\Pages\ListTranslations::class)
            ->callTableAction('edit', $row, ['en' => 'Without placeholder'])->assertHasTableActionErrors(['en']);
    }

    public function test_briefing_mail_is_english_for_english_recipients_and_german_otherwise(): void
    {
        Translation::create(['hash' => sha1('Ihr Wochenbriefing KW {1} – CHECKALL Intelligence'), 'de' => 'Ihr Wochenbriefing KW {1} – CHECKALL Intelligence', 'en' => 'Your weekly briefing week {1} – CHECKALL Intelligence']);
        Translation::create(['hash' => sha1('Ihr Wochenbriefing'), 'de' => 'Ihr Wochenbriefing', 'en' => 'Your weekly briefing']);
        $data = \App\Support\WeeklyBriefing::sample();

        $en = (new \App\Mail\BriefingMail($data))->locale('en');
        $de = new \App\Mail\BriefingMail($data);
        $this->assertStringContainsString('Your weekly briefing week '.$data['week'], $this->subjectOf($en, 'en'));
        $this->assertStringContainsString('Ihr Wochenbriefing KW '.$data['week'], $this->subjectOf($de, 'de'));
        $this->assertStringContainsString('Your weekly briefing', $this->htmlOf($en, 'en'));
        $this->assertStringContainsString('Ihr Wochenbriefing', $this->htmlOf($de, 'de'));
    }

    private function subjectOf(\Illuminate\Mail\Mailable $m, string $locale): string
    {
        return $this->withLocale($locale, fn () => $m->envelope()->subject);
    }

    private function htmlOf(\Illuminate\Mail\Mailable $m, string $locale): string
    {
        return $this->withLocale($locale, fn () => $m->render());
    }

    private function withLocale(string $locale, \Closure $fn): string
    {
        $old = app()->getLocale();
        app()->setLocale($locale);
        try {
            return $fn();
        } finally {
            app()->setLocale($old);
        }
    }

    public function test_pretranslation_covers_logistics_suppliers_help_and_start_page_and_every_url_exists(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin', 'radars' => ['fresh', 'energy', 'commodity', 'logistics', 'supplier'], 'active' => true]);
        $m = new \ReflectionMethod(\App\Modules\FreshRadar\Console\UebersetzenCommand::class, 'urls');
        $m->setAccessible(true);
        $urls = $m->invoke(app(\App\Modules\FreshRadar\Console\UebersetzenCommand::class));
        foreach (['/app', '/app/hilfe', '/app/logistik/routen', '/app/lieferanten/meine', '/app/lieferanten/sorgfalt', '/app/rohstoffe/materialien', '/app/rohstoffe/gartenbau'] as $must) {
            $this->assertContains($must, $urls);
        }
        $this->actingAs($admin);
        foreach (array_filter($urls, fn ($u) => ! str_contains($u, 'markt=') && $u !== '/') as $u) {   // die neuen, marktunabhängigen Seiten
            $this->get($u)->assertOk();
        }
    }

    public function test_pretranslation_can_be_limited_to_the_market_independent_pages(): void
    {
        \App\Models\User::factory()->create(['role' => 'admin', 'active' => true]);
        $this->artisan('freshradar:uebersetzen', ['--durchgaenge' => 1, '--nur-neue' => true])->expectsOutputToContain('Durchgang 1')->assertSuccessful();
    }
}
