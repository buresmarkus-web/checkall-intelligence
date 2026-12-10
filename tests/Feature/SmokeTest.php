<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\SupplierRadar\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Rauchtest: ruft JEDE Kundenseite (und jede Admin-Seite) aller Radare auf – mit leerer Datenbank (alles Datenlücke) und mit Beispieldaten,
 * auf Deutsch und Englisch. Keine Seite darf mit einem Serverfehler (5xx) antworten. Fängt Fehler, die nur bei bestimmten Daten oder echtem Cache auftreten.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> alle GET-Adressen unter einem Präfix; Platzhalter werden ersetzt (Export: pdf und csv). */
    private function urls(string $prefix): array
    {
        $out = [];
        foreach (Route::getRoutes() as $r) {
            if (! in_array('GET', $r->methods(), true) || ! str_starts_with($r->uri(), $prefix)) {
                continue;
            }
            $uri = $r->uri();
            if (str_contains($uri, '{format}')) {
                $out[] = str_replace('{format}', 'pdf', $uri);
                $out[] = str_replace('{format}', 'csv', $uri);
            } elseif (str_contains($uri, 'rohstoffe/{key}')) {
                $out[] = str_replace('{key}', 'kupfer', $uri);
            } elseif (! str_contains($uri, '{')) {
                $out[] = $uri;
            }
        }

        return array_values(array_unique($out));
    }

    private function seedData(User $u): void
    {
        $mk = fn ($src, $type, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => $type, 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        $mk('travel_warnings', 'country', 'BD', 'travel_warning', 3);
        $mk('governance_wgi', 'country', 'BD', 'political_stability', -1.3, ['year' => 2024]);
        $mk('gdacs', 'country', 'BD', 'gdacs_alert', 2, ['name' => 'Flut']);
        $mk('autobahn_api', 'road', 'A7', 'traffic_counts', 1, ['roadworks' => 5, 'closures' => 4, 'warnings' => 12]);
        SourceStatus::syncWithConfig();
        SourceStatus::where('key', 'gdacs')->update(['last_ok_at' => now()]);
        Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7', 'road:A9'], 'importance' => 'high']);
        app(\App\Modules\LogisticsRadar\Services\LogisticsScoreRunner::class)->run();
        app(\App\Modules\SupplierRadar\Services\SupplierTrend::class)->snapshot(app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class));
    }

    private function sweep(User $u, string $locale): array
    {
        $bad = [];
        $this->actingAs($u)->withSession(['locale' => $locale]);
        foreach ($this->urls('app') as $uri) {
            $r = $this->get('/'.$uri);
            if ($r->status() >= 500) {
                $bad[] = $locale.' /'.$uri.' → '.$r->status();
            }
        }

        return $bad;
    }

    public function test_every_customer_page_works_without_data_in_german_and_english(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['fresh', 'energy', 'commodity', 'logistics', 'supplier']]);
        $this->assertGreaterThan(50, count($this->urls('app')), 'der Rauchtest muss wirklich alle Kundenseiten finden');
        $this->assertSame([], array_merge($this->sweep($u, 'de'), $this->sweep($u, 'en')));
    }

    public function test_every_customer_page_works_with_data_and_a_real_cache_store(): void
    {
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::flush();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['fresh', 'energy', 'commodity', 'logistics', 'supplier']]);
        $this->seedData($u);
        $this->assertSame([], array_merge($this->sweep($u, 'de'), $this->sweep($u, 'de')));   // zweimal: zweiter Aufruf liest aus dem Cache
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_every_admin_page_works(): void
    {
        $a = User::factory()->create(['role' => 'admin']);
        $this->seedData($a);
        $this->assertGreaterThan(10, count($this->urls('admin')), 'der Rauchtest muss die Admin-Seiten finden');
        $bad = [];
        $this->actingAs($a);
        foreach ($this->urls('admin') as $uri) {
            if (str_contains($uri, 'logout') || str_contains($uri, 'login')) {
                continue;
            }
            $r = $this->get('/'.$uri);
            if ($r->status() >= 500) {
                $bad[] = '/'.$uri.' → '.$r->status();
            }
        }
        $this->assertSame([], $bad);
    }
}
