<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use App\Modules\FreshRadar\Services\TrendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrendTodayTest extends TestCase
{
    use RefreshDatabase;

    private function score(Product $p, $at, string $level, ?float $score, string $urgency = 'normal'): void
    {
        Score::create(['product_id' => $p->id, 'calculated_at' => $at, 'methodology' => 't', 'level' => $level, 'score' => $score, 'coverage' => 1, 'impact' => 50, 'urgency' => $urgency,
            'result' => ['level' => $level, 'score' => $score, 'urgency' => $urgency, 'headline' => 'Test', 'impact' => ['level' => 'mid', 'score' => 50], 'vulnerability' => ['label' => 'niedrig'], 'drivers' => [], 'methodology' => 't', 'coverage' => 1, 'region' => ['label' => 'X', 'country' => 'AT', 'type' => 'at', 'country_name' => 'Österreich']], 'input' => []]);
    }

    public function test_without_a_reference_calculation_there_is_no_trend_and_no_invented_unchanged(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::first();
        $this->score($p, now(), 'watch', 30);

        $t = app(TrendService::class);
        $this->assertSame('none', $t->trend($p->id)['dir']);
        $this->assertSame([], $t->changes());
        $this->assertNull($t->snapshots()['ref']);
    }

    public function test_trend_arrows_and_level_changes_against_yesterday(): void
    {
        app(StammdatenImporter::class)->import();
        [$a, $b, $c, $d] = Product::orderBy('id')->take(4)->get()->all();
        // Ein gemeinsamer Zeitpunkt je Lauf (wie im ScoreRunner): getrennte now()-Aufrufe konnten über eine Sekundengrenze laufen und den Test zufällig scheitern lassen.
        $y = now()->subHours(24)->startOfSecond();
        $n = now()->startOfSecond();
        $this->score($a, $y, 'watch', 30);   $this->score($a, $n, 'elevated', 50, 'high');   // schlechter
        $this->score($b, $y, 'elevated', 50); $this->score($b, $n, 'watch', 30);              // besser
        $this->score($c, $y, 'stable', 10);   $this->score($c, $n, 'stable', 12);             // unverändert (unter Schwelle)
        $this->score($d, $y, 'unclear', null); $this->score($d, $n, 'watch', 30);            // Datenlage

        $t = new TrendService;
        $this->assertSame('up', $t->trend($a->id)['dir']);
        $this->assertSame('down', $t->trend($b->id)['dir']);
        $this->assertSame('flat', $t->trend($c->id)['dir']);
        $this->assertSame('none', $t->trend($d->id)['dir']);          // null-Wert: kein Vergleich statt 0
        $kinds = collect($t->changes())->pluck('kind', 'product_id')->all();
        $this->assertSame('worse', $kinds[$a->id]);
        $this->assertSame('better', $kinds[$b->id]);
        $this->assertSame('data', $kinds[$d->id]);
        $this->assertArrayNotHasKey($c->id, $kinds);
        $this->assertSame('worse', collect($t->changes())->first()['kind']);   // schlechter zuerst
    }

    public function test_series_uses_last_value_per_day_and_leaves_gaps_unfilled(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::first();
        $this->score($p, now()->subDays(2)->setTime(10, 0), 'watch', 20);
        $this->score($p, now()->subDays(2)->setTime(22, 0), 'watch', 25);   // zählt für den Tag
        $this->score($p, now(), 'watch', 40);

        $s = (new TrendService)->series(7)[$p->id];
        $this->assertSame([25.0, 40.0], $s);                                // kein Eintrag für den Tag dazwischen
    }

    public function test_today_page_shows_changes_actions_and_honest_empty_states(): void
    {
        app(StammdatenImporter::class)->import();
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese')->assertOk()->assertSee('Noch keine Berechnung');

        app(ScoreRunner::class)->run();
        $this->get('/app/obst-gemuese')->assertOk()->assertSee('Vergleich folgt')->assertSee('Was ist neu seit gestern?')->assertSee('Jetzt handeln')->assertSee('Datenlage');

        $p = Product::where('key', 'apfel')->first();
        Score::where('product_id', $p->id)->update(['calculated_at' => now()->subHours(25), 'level' => 'watch', 'score' => 20]);
        Score::where('product_id', '!=', $p->id)->update(['calculated_at' => now()->subHours(25)]);
        app(ScoreRunner::class)->run();
        $this->get('/app/obst-gemuese')->assertOk()->assertDontSee('Vergleich folgt');
    }

    public function test_overview_and_product_pages_show_trend_and_sparkline(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::where('key', 'apfel')->first();
        $this->score($p, now()->subDay(), 'watch', 20);
        $this->score($p, now(), 'elevated', 45, 'high');
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('Lage-Wert +25 seit gestern');
        $this->get('/app/obst-gemuese/sorte/apfel')->assertOk()->assertSee('Verlauf Lage-Wert', false)->assertSee('Lage-Wert +25 seit gestern');
    }

    public function test_role_tabs_show_their_information_and_honest_gaps(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $this->actingAs(User::factory()->member()->create());
        $base = '/app/obst-gemuese/sorte/apfel';

        $this->get($base)->assertOk()->assertSee('Überblick')->assertSee('Einkauf')->assertSee('Disposition')->assertSee('Qualität');

        $this->get("$base?rolle=einkauf")->assertOk()->assertSee('Alternativen bei Ausfall')->assertSee('Saison in Österreich')->assertSee('Markt und Herkunft')->assertSee('Datenlücke');
        $this->get("$base?rolle=dispo")->assertOk()->assertSee('Wetter in der Herkunftsregion')->assertSee('Seewege')->assertSee('Transit-Hinweise');
        $this->get("$base?rolle=qs")->assertOk()->assertSee('Lebensmittelwarnungen (RASFF)')->assertSee('Pflanzenschutz (EPPO)')->assertSee('Regelwerk und Handel');
        $this->get("$base?rolle=hacker")->assertOk()->assertSee('Gute Nachrichten');   // ungültig → Überblick
    }

    public function test_qs_tab_lists_rasff_notifications_with_country_only_notice_and_dispo_shows_forecast(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $apfel = Product::where('key', 'apfel')->first();
        $res = Score::where('product_id', $apfel->id)->first()->result;
        $iso = $res['region']['country'];
        $label = $res['region']['label'];
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'rasff', 'subject_type' => 'country', 'subject_key' => $iso, 'metric' => 'rasff_30d_count', 'period' => 'rolling30', 'value' => 1, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['latest' => [['reference' => '2026.1234', 'date' => '01-12-2026 10:00:00', 'subject' => 'Pesticide residues in apples', 'category' => 'x']]]]);
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'open_meteo', 'subject_type' => 'region', 'subject_key' => $label, 'metric' => 'forecast14d', 'period' => 'next14d', 'value' => 14, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['days' => array_map(fn ($i) => now()->addDays($i)->format('Y-m-d'), range(0, 13)), 'precip' => array_fill(0, 14, 1.0), 'tmax' => array_fill(0, 14, 15.0), 'tmin' => array_fill(0, 14, 5.0), 'current' => null, 'precip14' => 14.0, 'country' => $iso, 'plan' => 'free']]);
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/sorte/apfel?rolle=qs')->assertOk()->assertSee('Pesticide residues in apples')->assertSee('nicht dieser Sorte');   // alter Stand ohne Einzelmeldungen
        $this->get('/app/obst-gemuese/sorte/apfel?rolle=dispo')->assertOk()->assertSee('Regen und Höchsttemperatur', false)->assertSee('Summe 14 Tage: 14,0 mm');
    }

    private function seedScores(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
    }

    public function test_watchlist_toggle_is_per_user_and_filters_overview_and_today(): void
    {
        $this->seedScores();
        $a = User::factory()->member()->create();
        $b = User::factory()->member()->create();

        $this->actingAs($a)->post('/app/obst-gemuese/merkliste/apfel')->assertRedirect();
        $this->get('/app/obst-gemuese/sorten?merkliste=1')->assertOk()->assertSee('Apfel')->assertDontSee('Birne');
        $this->get('/app/obst-gemuese')->assertSee('Meine Merkliste');
        $this->get('/app/obst-gemuese/sorte/apfel')->assertSee('Auf der Merkliste');

        $this->actingAs($b)->get('/app/obst-gemuese/sorten?merkliste=1')->assertSee('Merkliste ist leer');
        $this->actingAs($a)->post('/app/obst-gemuese/merkliste/apfel');
        $this->assertSame(0, \App\Modules\FreshRadar\Models\Watch::count());
        $this->post('/app/obst-gemuese/merkliste/gibt-es-nicht')->assertNotFound();
    }

    public function test_actions_are_private_unless_shared_and_only_the_author_can_delete(): void
    {
        $this->seedScores();
        $a = User::factory()->member()->create(['name' => 'Anna']);
        $b = User::factory()->member()->create(['name' => 'Ben']);

        $this->actingAs($a)->post('/app/obst-gemuese/massnahmen', ['title' => 'Privat', 'product_key' => 'apfel'])->assertRedirect('/app/obst-gemuese/massnahmen');
        $this->post('/app/obst-gemuese/massnahmen', ['title' => 'Geteilt', 'owner' => 'Einkauf', 'due_date' => now()->subDay()->format('Y-m-d'), 'shared' => '1']);

        $this->actingAs($b)->get('/app/obst-gemuese/massnahmen')->assertOk()->assertSee('Geteilt')->assertSee('geteilt von Anna')->assertSee('überfällig')->assertDontSee('Privat');
        $shared = \App\Modules\FreshRadar\Models\Action::where('title', 'Geteilt')->first();
        $private = \App\Modules\FreshRadar\Models\Action::where('title', 'Privat')->first();

        $this->post("/app/obst-gemuese/massnahmen/{$shared->id}/status", ['status' => 'doing'])->assertRedirect();
        $this->assertSame('doing', $shared->fresh()->status);
        $this->post("/app/obst-gemuese/massnahmen/{$private->id}/status", ['status' => 'done'])->assertForbidden();
        $this->delete("/app/obst-gemuese/massnahmen/{$shared->id}")->assertForbidden();
        $this->actingAs($a)->delete("/app/obst-gemuese/massnahmen/{$shared->id}")->assertRedirect();
        $this->assertNull(\App\Modules\FreshRadar\Models\Action::find($shared->id));

        $this->post('/app/obst-gemuese/massnahmen', ['title' => '', 'product_key' => 'nope'])->assertSessionHasErrors(['title', 'product_key']);
        $this->get('/app/obst-gemuese/sorte/apfel')->assertSee('Privat');
    }

    public function test_scenario_lists_direct_and_partial_dependencies_and_alternatives_in_other_countries(): void
    {
        $this->seedScores();
        $svc = app(\App\Modules\FreshRadar\Services\ScenarioService::class);
        $countries = $svc->countries();
        $top = $countries[0];
        $r = $svc->run($top['iso']);

        $this->assertSame($top['direct'], $r['summary']['direct']);
        foreach ($r['rows'] as $row) {
            $this->assertTrue($row['alternatives']->every(fn ($a) => $a->country_iso2 !== $top['iso']));   // Ausweich liegt nie im ausgefallenen Land
            $this->assertSame($row['alternatives']->isEmpty(), $row['no_alt']);
        }

        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/szenario')->assertOk()->assertSee('Wähle ein Land');
        $this->get('/app/obst-gemuese/szenario?land='.$top['iso'])->assertOk()->assertSee('Sorten direkt betroffen')->assertSee('keine Zusage', false);
        $this->get('/app/obst-gemuese/szenario?land=XX')->assertOk()->assertSee('Wähle ein Land');
        $this->get('/app/obst-gemuese/regionen')->assertSee('Ausfall simulieren');
    }

    public function test_scenario_marks_import_partner_with_large_share_as_partial(): void
    {
        $this->seedScores();
        $p = Product::where('key', 'apfel')->first();
        $s = Score::where('product_id', $p->id)->first();
        $in = $s->input;
        $in['hhi'] = ['value' => 0.5, 'period' => 'x', 'partners' => 3, 'top' => ['PL' => 0.6, 'IT' => 0.1]];
        $s->update(['input' => $in]);

        $r = app(\App\Modules\FreshRadar\Services\ScenarioService::class)->run('PL');
        $row = collect($r['rows'])->first(fn ($x) => $x['product']->key === 'apfel' && $x['kind'] === 'partial');
        $this->assertNotNull($row);
        $this->assertEquals(0.6, $row['share']);
        $this->assertNull(collect(app(\App\Modules\FreshRadar\Services\ScenarioService::class)->run('IT')['rows'])->first(fn ($x) => $x['product']->key === 'apfel' && $x['kind'] === 'partial'));   // 10 % reicht nicht
    }

    public function test_admin_weight_override_replaces_the_automatic_weight_and_is_labelled(): void
    {
        $this->seedScores();
        $p = Product::where('key', 'apfel')->first();
        $before = Score::where('product_id', $p->id)->first()->result['impact']['score'];

        $p->update(['weight_override' => 5]);
        app(ScoreRunner::class)->run();
        $s = Score::where('product_id', $p->id)->latest('id')->first();
        $this->assertSame(5, $s->input['market_weight']);
        $this->assertStringContainsString('vom Administrator festgelegt', $s->input['market_note']);
        $this->assertGreaterThanOrEqual($before, $s->result['impact']['score']);

        $p->update(['weight_override' => '']);
        $this->assertNull($p->fresh()->weight_override);
        $p->update(['weight_override' => 9]);
        $this->assertNull($p->fresh()->weight_override);          // außerhalb 1–5 verworfen

        // Stammdaten-Import überschreibt den Wert nicht
        $p->update(['weight_override' => 3]);
        app(StammdatenImporter::class)->import();
        $this->assertSame(3, $p->fresh()->weight_override);
    }

    public function test_sortenwerte_page_is_admin_only_and_lists_products(): void
    {
        $this->seedScores();
        $this->actingAs(User::factory()->member()->create());
        $this->get('/admin/products')->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->get('/admin/products')->assertOk()->assertSee('Sortenwerte')->assertSee('Apfel');
    }

    public function test_status_endpoint_reports_stale_and_ok_without_leaking_details(): void
    {
        $this->get('/status')->assertStatus(503)->assertJson(['status' => 'stale']);   // keine Berechnung = nicht frisch

        $this->seedScores();
        \App\Modules\FreshRadar\Models\SourceStatus::syncWithConfig();
        $r = $this->get('/status');
        $r->assertStatus(503)->assertJsonStructure(['status', 'score_age_minutes', 'problems', 'checked_at']);   // Quellen noch nie abgerufen
        $this->assertStringNotContainsString('password', strtolower($r->getContent()));

        foreach (\App\Modules\FreshRadar\Models\SourceStatus::all() as $s) {
            $s->update(['status' => 'ok', 'last_ok_at' => now(), 'last_run_at' => now()]);
        }
        $this->get('/status')->assertOk()->assertJson(['status' => 'ok', 'problems' => []]);

        Score::query()->update(['calculated_at' => now()->subHours(5)]);
        $this->get('/status')->assertStatus(503);
    }

    public function test_backup_command_builds_command_without_password_prunes_old_files_and_refuses_sqlite(): void
    {
        $cmd = new \App\Modules\FreshRadar\Console\BackupCommand;
        $line = $cmd->command(['host' => 'db.example', 'port' => 3306, 'username' => 'u', 'database' => 'd', 'password' => 'GEHEIM-PW']);
        $this->assertStringNotContainsString('GEHEIM-PW', $line);
        $this->assertStringContainsString('mysqldump', $line);

        $dir = sys_get_temp_dir().'/bk'.uniqid();
        mkdir($dir);
        foreach ([40, 20, 3, 1] as $days) {
            touch("$dir/db-$days.sql.gz", now()->subDays($days)->timestamp);
        }
        $this->assertSame(2, $cmd->prune($dir, 14));                   // 40 und 20 Tage alt
        $left = array_map('basename', glob("$dir/db-*.sql.gz"));
        sort($left);
        $this->assertSame(['db-1.sql.gz', 'db-3.sql.gz'], $left);

        $old = sys_get_temp_dir().'/bk'.uniqid();
        mkdir($old);
        touch("$old/db-9.sql.gz", now()->subDays(90)->timestamp);
        $this->assertSame(0, $cmd->prune($old, 14));                   // die jüngste Sicherung bleibt immer

        $this->artisan('freshradar:backup')->expectsOutputToContain('nur für MySQL/MariaDB')->assertFailed();
    }

    public function test_cron_endpoints_need_no_secret_run_what_is_due_once_and_reveal_nothing_internal(): void
    {
        app(StammdatenImporter::class)->import();
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 500)]);
        config(['freshradar.cron.token' => '', 'freshradar.cron.budget_seconds' => 600]);

        $r = $this->get('/cron/run');
        $r->assertOk()->assertJson(['status' => 'ok', 'calculated' => true])->assertJsonStructure(['ran', 'deferred']);
        $this->assertGreaterThan(0, $r->json('ran'));
        $this->assertIsInt($r->json('ran'));                                                         // nur Zählung, keine Quellennamen
        $this->assertFalse($r->headers->has('set-cookie'));                                          // keine Cookies/Sitzung im Verlauf des Zeitdienstes
        $this->get('/cron/run')->assertStatus(202)->assertJson(['status' => 'wait']);                // Wartezeit für alle Aufrufer zusammen
    }

    public function test_cron_endpoint_can_optionally_require_a_token(): void
    {
        app(StammdatenImporter::class)->import();
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 500)]);
        config(['freshradar.cron.token' => 'geheim-token-123']);

        $this->get('/cron/run')->assertForbidden();
        $this->get('/cron/run?token=geheim-token-123')->assertForbidden();                            // nur Header
        $this->withHeader('X-Cron-Token', 'geheim-token-123')->get('/cron/run')->assertOk();
    }

    public function test_cron_endpoint_defers_sources_when_time_budget_is_used_up(): void
    {
        app(StammdatenImporter::class)->import();
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 500)]);
        config(['freshradar.cron.token' => '', 'freshradar.cron.budget_seconds' => 0]);

        $r = $this->get('/cron/run');
        $this->assertSame(0, $r->json('ran'));
        $this->assertGreaterThan(0, $r->json('deferred'));                                           // wird beim nächsten Anstoß erledigt
    }

    public function test_cron_ki_does_nothing_without_access_and_runs_at_most_one_job_inline(): void
    {
        config(['freshradar.cron.token' => '']);
        $this->get('/cron/ki')->assertOk()->assertJson(['status' => 'kein-zugang']);
        $this->get('/cron/ki')->assertOk()->assertJson(['status' => 'kein-zugang']);                 // ohne Arbeit keine Wartezeit

        app(StammdatenImporter::class)->import();
        \App\Modules\FreshRadar\Services\Credentials::set('anthropic', 'sk-test');
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 500)]);
        $this->get('/cron/ki')->assertOk()->assertJson(['status' => 'ok']);
        $this->assertSame(1, \App\Modules\FreshRadar\Models\AiRun::count());                     // höchstens ein Lauf je Aufruf
        $this->get('/cron/ki')->assertStatus(202);                                                    // Wartezeit
    }

    public function test_cron_backup_is_skipped_when_a_fresh_backup_exists_and_reports_when_background_is_impossible(): void
    {
        config(['freshradar.cron.token' => '']);
        $dir = storage_path('app/backups');
        @mkdir($dir, 0750, true);
        foreach (glob("$dir/db-*.sql.gz") as $f) {
            unlink($f);
        }

        $this->get('/cron/backup')->assertOk()->assertJson(['status' => 'nicht-moeglich']);          // im Test ist der Hintergrundstart aus
        \Illuminate\Support\Facades\Cache::flush();

        touch("$dir/db-test.sql.gz");
        $this->get('/cron/backup')->assertOk()->assertJson(['status' => 'aktuell']);
        unlink("$dir/db-test.sql.gz");
    }

    public function test_collect_and_ki_commands_refuse_to_run_twice_at_the_same_time(): void
    {
        $lock = \Illuminate\Support\Facades\Cache::lock('freshradar-collect', 60);
        $this->assertTrue($lock->get());
        $this->artisan('freshradar:collect')->expectsOutputToContain('läuft bereits')->assertSuccessful();
        $lock->release();

        $kiLock = \Illuminate\Support\Facades\Cache::lock('freshradar-ki', 60);
        $this->assertTrue($kiLock->get());
        $this->artisan('freshradar:ki')->expectsOutputToContain('läuft bereits')->assertSuccessful();
        $kiLock->release();
    }

    public function test_ama_is_only_parsed_when_a_new_issue_link_appears(): void
    {
        $page = '<h2>Aktueller Marktbericht</h2><a href="/media/abc123/marktbericht_dezember.pdf">PDF</a>';
        \Illuminate\Support\Facades\Http::fake(['*marktbericht' => \Illuminate\Support\Facades\Http::response($page), '*' => \Illuminate\Support\Facades\Http::response('kaputt', 500)]);
        Observation::create(['source_key' => 'ama', 'subject_type' => 'ama_item', 'subject_key' => 'Äpfel|Österreich', 'metric' => 'ama_price_eur_kg', 'period' => '2026-W44', 'value' => 1.5, 'status' => 'ok', 'fetched_at' => now()->subDay(),
            'payload' => ['from' => 1.4, 'to' => 1.6, 'unit' => 'kg', 'issue' => 'x', 'report' => 'https://www.ama.at/media/abc123/marktbericht_dezember.pdf']]);

        $rows = (new \App\Modules\FreshRadar\Collectors\AmaCollector)->collect();

        $this->assertCount(1, $rows);                                                                 // PDF-Download (würde 500 liefern) wurde gar nicht versucht
        $this->assertEquals(1.5, $rows[0]['value']);
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($r) => str_contains($r->url(), '.pdf'));
    }

    public function test_today_page_names_the_reason_for_unclear_sorts(): void
    {
        $this->seedScores();
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese')->assertOk()->assertSee('nicht belegt – meist');
    }

    public function test_aborted_source_process_is_recorded_as_error_without_credentials(): void
    {
        \App\Modules\FreshRadar\Services\Credentials::set('anthropic', 'sk-ant-supergeheim');
        $cmd = new \App\Modules\FreshRadar\Console\CollectCommand;
        $cmd->markAborted('meteoalarm', now()->subMinute(), "PHP Fatal error:  Allowed memory size of 134217728 bytes exhausted sk-ant-supergeheim\nStack trace:");

        $s = \App\Modules\FreshRadar\Models\SourceStatus::find('meteoalarm');
        $this->assertSame('error', $s->status);
        $this->assertStringContainsString('memory size', $s->last_error);
        $this->assertStringNotContainsString('sk-ant-supergeheim', $s->last_error);
        $this->assertSame('error', \App\Modules\FreshRadar\Models\CollectorRun::where('source_key', 'meteoalarm')->first()->status);
    }

    public function test_meteoalarm_reads_big_feeds_as_a_stream_and_keeps_errors_as_gaps(): void
    {
        app(StammdatenImporter::class)->import();
        $future = now()->addHours(5)->toIso8601String();
        $past = now()->subHours(5)->toIso8601String();
        $alert = fn ($id, $sev, $exp) => ['alert' => ['identifier' => $id, 'info' => [['severity' => $sev, 'event' => 'Wind', 'onset' => now()->subHour()->toIso8601String(), 'expires' => $exp, 'area' => [['areaDesc' => 'Steiermark']]]]]];
        $big = array_merge([$alert('a', 'Severe', $future), $alert('b', 'Extreme', $past)], array_map(fn ($i) => $alert("x$i", 'Minor', $future), range(1, 300)));
        \Illuminate\Support\Facades\Http::fake(['*feeds-austria*' => \Illuminate\Support\Facades\Http::response(json_encode(['warnings' => $big])), '*feeds-italy*' => \Illuminate\Support\Facades\Http::response('{"x":1}'), '*' => \Illuminate\Support\Facades\Http::response(json_encode(['warnings' => []]))]);

        $rows = collect((new \App\Modules\FreshRadar\Collectors\MeteoAlarmCollector)->collect())->keyBy('subject_key');

        $this->assertEquals(2.0, $rows['AT']['value']);                      // Severe gültig, Extreme abgelaufen, Minor zählt nicht
        $this->assertSame(1, $rows['AT']['payload']['active_count']);
        $this->assertSame('gap', $rows['IT']['status']);                     // unerwartetes Format = Lücke, nie 0
        $this->assertEquals(0.0, $rows['ES']['value']);                      // leerer, gültiger Feed = keine Warnung
    }

    public function test_meteoalarm_retries_temporary_server_errors_but_keeps_permanent_failures_as_gaps(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*feeds-austria*' => \Illuminate\Support\Facades\Http::sequence()->push('', 500)->push(json_encode(['warnings' => []]), 200),
            '*feeds-italy*' => \Illuminate\Support\Facades\Http::response('', 500),
            '*' => \Illuminate\Support\Facades\Http::response(json_encode(['warnings' => []])),
        ]);

        $rows = collect((new \App\Modules\FreshRadar\Collectors\MeteoAlarmCollector)->collect())->keyBy('subject_key');

        $this->assertEquals(0.0, $rows['AT']['value']);                      // nach 500 beim zweiten Versuch erfolgreich
        $this->assertSame('gap', $rows['IT']['status']);                     // dauerhaft 500 = Lücke, nie 0
        $this->assertStringContainsString('HTTP 500', $rows['IT']['gap_reason']);
    }

    public function test_rasff_matcher_assigns_notifications_by_longest_term_and_ignores_unrelated(): void
    {
        $m = new \App\Modules\FreshRadar\Services\RasffMatcher;
        $this->assertSame('apfel', $m->productOf('Pesticide residues in apples from Poland'));
        $this->assertSame('rotkraut', $m->productOf('Mycotoxins in red cabbage'));                // länger als „cabbage“
        $this->assertSame('kraut', $m->productOf('Foreign body in cabbage'));
        $this->assertSame('suesskartoffel', $m->productOf('Residues in sweet potatoes'));
        $this->assertSame('wassermelone', $m->productOf('Salmonella in watermelon'));              // nicht „melon“
        $this->assertNull($m->productOf('Aflatoxins in pistachios'));                              // keine Sorte der Liste
        $this->assertNull($m->productOf('Pineappleton seeds'));                                    // nur ganze Wörter
    }

    public function test_qs_tab_shows_product_specific_rasff_notifications_and_counts_the_rest(): void
    {
        $this->seedScores();
        $res = Score::where('product_id', Product::where('key', 'apfel')->first()->id)->first()->result;
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'rasff', 'subject_type' => 'country', 'subject_key' => $res['region']['country'], 'metric' => 'rasff_30d_count', 'period' => 'rolling30', 'value' => 3, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['latest' => [], 'items' => [
                ['reference' => '2026.1', 'date' => '01-12-2026', 'subject' => 'Pesticide residues in apples'],
                ['reference' => '2026.2', 'date' => '02-12-2026', 'subject' => 'Salmonella in tomatoes'],
                ['reference' => '2026.3', 'date' => '03-12-2026', 'subject' => 'Listeria in lettuce'],
            ]]]);
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/sorte/apfel?rolle=qs')->assertOk()->assertSee('1 Meldung(en) zu Apfel')->assertSee('Pesticide residues in apples')
            ->assertSee('2 weitere Meldung(en)')->assertDontSee('Salmonella in tomatoes');
    }

    public function test_menu_is_short_and_nothing_is_lost_behind_switchers(): void
    {
        $this->seedScores();
        $this->actingAs(User::factory()->member()->create());

        $nav = $this->get('/app/obst-gemuese')->assertOk()->getContent();
        foreach (['>Heute<', '>Sorten<', '>Regionen<', '>Maßnahmen<', '>KI<'] as $label) {
            $this->assertStringContainsString($label, $nav);
        }
        $this->assertStringNotContainsString('aria-label="Ansicht"', $nav);                          // Heute hat keinen Umschalter

        foreach (['/sorten', '/entscheidungen', '/markt', '/saison'] as $u) {                        // Sorten: vier Ansichten
            $this->get('/app/obst-gemuese'.$u)->assertOk()->assertSee('aria-label="Ansicht"', false)->assertSee('Entscheidungen')->assertSee('Saison')->assertSee('Markt &amp; Relevanz', false);
        }
        foreach (['/regionen', '/wetter', '/szenario'] as $u) {                                      // Regionen: drei Ansichten
            $this->get('/app/obst-gemuese'.$u)->assertOk()->assertSee('Länder &amp; Klumpen', false)->assertSee('Wetter')->assertSee('Ausfall-Szenario');
        }
    }

    public function test_season_page_and_supply_chain_strip(): void
    {
        $this->seedScores();
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/saison')->assertOk()->assertSee('Apfel')->assertSee('reine Importware')->assertSee('Planungshilfe');
        $this->get('/app/obst-gemuese/saison?kategorie=obst')->assertOk();

        $this->get('/app/obst-gemuese/sorte/apfel')->assertOk()->assertSee('Feld &amp; Herkunft', false)->assertSee('Transport')->assertSee('Lager &amp; Qualität', false)->assertSee('Preis &amp; Handel', false)->assertSee('kein eigener Messwert');
    }

    public function test_admin_can_purge_all_actions_of_a_user_without_seeing_them_and_others_stay(): void
    {
        $anna = User::factory()->member()->create(['name' => 'Anna']);
        $ben = User::factory()->member()->create(['name' => 'Ben']);
        foreach ([['Privat A', false], ['Geteilt A', true]] as [$t, $sh]) {
            \App\Modules\FreshRadar\Models\Action::create(['user_id' => $anna->id, 'title' => $t, 'shared' => $sh, 'status' => 'open']);
        }
        \App\Modules\FreshRadar\Models\Action::create(['user_id' => $ben->id, 'title' => 'Von Ben', 'shared' => false, 'status' => 'open']);

        $this->actingAs(User::factory()->create());
        $page = \Livewire\Livewire::test(\App\Filament\Resources\Users\Pages\ListUsers::class);
        $page->assertTableActionVisible('purgeActions', $anna);
        $this->assertStringNotContainsString('Privat A', $page->html());                       // Inhalt nie sichtbar

        $page->callTableAction('purgeActions', $anna);

        $this->assertSame(0, \App\Modules\FreshRadar\Models\Action::where('user_id', $anna->id)->count());
        $this->assertSame(1, \App\Modules\FreshRadar\Models\Action::where('user_id', $ben->id)->count());      // andere unberührt
        \Livewire\Livewire::test(\App\Filament\Resources\Users\Pages\ListUsers::class)->assertTableActionHidden('purgeActions', $anna);   // nichts mehr zu löschen
    }

    public function test_private_actions_are_never_visible_to_others_including_admins_in_the_user_area(): void
    {
        $anna = User::factory()->member()->create();
        \App\Modules\FreshRadar\Models\Action::create(['user_id' => $anna->id, 'title' => 'Geheim privat', 'shared' => false, 'status' => 'open', 'product_key' => 'apfel']);
        $this->seedScores();

        $this->actingAs(User::factory()->create());                                          // Administrator
        $this->get('/app/obst-gemuese/massnahmen')->assertOk()->assertDontSee('Geheim privat');
        $this->get('/app/obst-gemuese/sorte/apfel')->assertOk()->assertDontSee('Geheim privat');
        $this->get('/app/obst-gemuese')->assertOk()->assertDontSee('Geheim privat');
    }

    public function test_gdacs_data_within_12_hours_counts_as_current_and_a_single_failed_run_does_not_trigger_the_alarm(): void
    {
        $this->seedScores();
        \App\Modules\FreshRadar\Models\SourceStatus::syncWithConfig();
        foreach (\App\Modules\FreshRadar\Models\SourceStatus::all() as $s) {
            $s->update(['status' => 'ok', 'last_ok_at' => now(), 'last_run_at' => now()]);
        }
        // GDACS: letzter Erfolg vor 5 Stunden, danach ein Fehlversuch
        \App\Modules\FreshRadar\Models\SourceStatus::find('gdacs')->update(['status' => 'error', 'last_ok_at' => now()->subHours(5), 'last_run_at' => now(), 'last_error' => 'Zeitüberschreitung']);
        $this->get('/status')->assertOk()->assertJson(['status' => 'ok', 'problems' => []]);

        \App\Modules\FreshRadar\Models\SourceStatus::find('gdacs')->update(['last_ok_at' => now()->subHours(13)]);
        $this->get('/status')->assertStatus(503)->assertJson(['problems' => ['gdacs' => 'stale']]);

        // Eingang: 5 Stunden alte Ereignisdaten sind noch „frisch“, 13 Stunden nicht
        \App\Modules\FreshRadar\Models\SourceStatus::find('gdacs')->update(['last_ok_at' => now()->subHours(5)]);
        $in = (new \App\Modules\FreshRadar\Risk\InputBuilder(config('freshradar_methodik')))->build();
        $this->assertArrayNotHasKey('gap', $in['apfel']['events']);
        \App\Modules\FreshRadar\Models\SourceStatus::find('gdacs')->update(['last_ok_at' => now()->subHours(13)]);
        $in = (new \App\Modules\FreshRadar\Risk\InputBuilder(config('freshradar_methodik')))->build();
        $this->assertArrayHasKey('gap', $in['apfel']['events']);
    }
}
