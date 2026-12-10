<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_german_is_default_and_english_can_be_chosen(): void
    {
        $this->get('/')->assertOk()->assertSee('Zugang anfragen')->assertSee('Die Radare.')->assertDontSee('Request access');

        $this->get('/sprache/en')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Request access')->assertSee('The radars.')->assertSee('Commodities')->assertSee('lang="en"', false);
        $this->get('/anmelden')->assertOk()->assertSee('Forgot password?')->assertSee('Stay signed in');

        $this->get('/sprache/de');
        $this->get('/')->assertSee('Zugang anfragen');
    }

    public function test_unknown_language_falls_back_to_german(): void
    {
        $this->get('/sprache/fr')->assertNotFound();
        $this->withSession(['locale' => 'xx'])->get('/')->assertSee('Zugang anfragen');
    }

    public function test_app_navigation_is_translated_and_says_analysis_is_german(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['commodity']]));
        $this->withSession(['locale' => 'en'])->get('/app/rohstoffe')->assertOk()->assertSee('Sign out')->assertSee('Today')->assertDontSee('available in German only');
    }

    public function test_levels_and_analysis_pages_are_translated(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity', 'energy']]);
        $this->actingAs($u)->withSession(['locale' => 'en']);
        $this->get('/app/rohstoffe/massnahmen')->assertOk()->assertSee('Suggestions from the current situation')->assertSee('New action')->assertSee('My actions');
        $this->get('/app/alarme')->assertOk()->assertSee('My alerts')->assertSee('New alert');
        $this->get('/app/rohstoffe/vergleich')->assertOk()->assertSee('Markets compared');
        $this->get('/app/energie')->assertOk()->assertSee('Situation by energy carrier');
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Today · Commodities');
    }

    public function test_every_translation_key_is_used_in_a_view(): void
    {
        $views = collect(glob(base_path('resources/views/{,*/,*/*/}*.blade.php'), GLOB_BRACE))->map(fn ($f) => file_get_contents($f))->implode("\n");
        foreach (array_keys(json_decode(file_get_contents(base_path('lang/en.json')), true)) as $k) {
            $esc = str_replace("'", "\\'", $k);
            $cfg = file_get_contents(base_path('config/radars.php')).file_get_contents(base_path('app/Modules/FreshRadar/Risk/Labels.php')).file_get_contents(base_path('app/Modules/FreshRadar/Services/DataBasis.php')).file_get_contents(base_path('app/Http/Controllers/Portal/AppController.php')).file_get_contents(base_path('app/Http/Controllers/Portal/SearchController.php')).file_get_contents(base_path('app/Http/Controllers/Portal/SupplierController.php'));
            $this->assertTrue(str_contains($views, "__('$esc'") || str_contains($cfg, "'$k'") || str_contains($views, "'$k'"), "Übersetzung ohne Verwendung: $k");
        }
    }
}
