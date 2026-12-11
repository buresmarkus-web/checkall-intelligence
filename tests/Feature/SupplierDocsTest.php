<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Models\SupplierDocument;
use App\Modules\SupplierRadar\Services\SupplierDocs;
use App\Modules\SupplierRadar\Services\SupplierDocReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupplierDocsTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
    }

    private function supplier(User $u, string $name = 'Metall GmbH'): Supplier
    {
        return Supplier::create(['user_id' => $u->id, 'name' => $name, 'country' => 'IT', 'importance' => 'mid']);
    }

    public function test_status_is_a_pure_function_of_date_and_thresholds(): void
    {
        $today = now('Europe/Vienna')->startOfDay();
        $this->assertSame(['key' => 'valid', 'days' => 200], SupplierDocs::status($today->copy()->addDays(200), $today));
        $this->assertSame('soon', SupplierDocs::status($today->copy()->addDays(60), $today)['key']);
        $this->assertSame('soon', SupplierDocs::status($today->copy()->addDays(0), $today)['key']);   // heute letzter Tag: noch gültig
        $this->assertSame(['key' => 'expired', 'days' => -1], SupplierDocs::status($today->copy()->subDay(), $today));
        $this->assertSame('none', SupplierDocs::summary([])['key']);   // nichts erfasst ist keine Entwarnung
    }

    public function test_owner_adds_and_deletes_documents_and_sees_scorecard(): void
    {
        $u = $this->user();
        $s = $this->supplier($u);
        $this->actingAs($u);
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Metall GmbH')->assertSee('noch nicht erfasst', false);
        $this->post('/app/lieferanten/meine/'.$s->id.'/nachweise', ['type' => 'ifs', 'issuer' => 'Zertifizierer X', 'reference' => 'A-1', 'valid_until' => now()->addDays(20)->toDateString(), 'note' => 'Audit im März'])->assertRedirect();
        $this->post('/app/lieferanten/meine/'.$s->id.'/nachweise', ['type' => 'ungueltig', 'valid_until' => now()->toDateString()])->assertSessionHasErrors('type');
        $this->post('/app/lieferanten/meine/'.$s->id.'/nachweise', ['type' => 'bio', 'valid_until' => 'kein-datum'])->assertSessionHasErrors('valid_until');
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('IFS')->assertSee('Zertifizierer X')->assertSee('Audit im März')->assertSee('läuft bald ab');
        $this->get('/app/lieferanten/meine')->assertOk()->assertSee('läuft bald ab');
        $doc = SupplierDocument::first();
        $this->delete('/app/lieferanten/meine/'.$s->id.'/nachweise/'.$doc->id)->assertRedirect();
        $this->assertSame(0, SupplierDocument::count());
        $this->get('/app/lieferanten/meine/'.$s->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_nobody_else_can_see_or_change_my_documents_not_even_an_admin(): void
    {
        $a = $this->user();
        $b = $this->user();
        $admin = User::factory()->create(['role' => 'admin', 'radars' => ['supplier']]);
        $s = $this->supplier($a, 'Nur Meine GmbH');
        $d = SupplierDocument::create(['user_id' => $a->id, 'supplier_id' => $s->id, 'type' => 'brc', 'issuer' => 'Geheimer Aussteller', 'valid_until' => now()->addYear(), 'note' => 'Streng vertraulich']);

        foreach ([$b, $admin] as $other) {
            $this->actingAs($other);
            $this->get('/app/lieferanten/meine/'.$s->id)->assertNotFound();
            $this->get('/app/lieferanten/meine/'.$s->id.'/pdf')->assertNotFound();
            $this->post('/app/lieferanten/meine/'.$s->id.'/nachweise', ['type' => 'ifs', 'valid_until' => now()->toDateString()])->assertNotFound();
            $this->delete('/app/lieferanten/meine/'.$s->id.'/nachweise/'.$d->id)->assertNotFound();
            $this->get('/app/lieferanten/meine')->assertOk()->assertDontSee('Geheimer Aussteller')->assertDontSee('Streng vertraulich')->assertDontSee('Nur Meine GmbH');
            $this->get('/app/lieferanten/export/csv')->assertOk()->assertDontSee('Geheimer Aussteller')->assertDontSee('Streng vertraulich');
        }
        // eigener Lieferant, fremder Nachweis (Pfad vermischt): ebenfalls 404
        $mine = $this->supplier($b, 'Meiner');
        $this->actingAs($b)->delete('/app/lieferanten/meine/'.$mine->id.'/nachweise/'.$d->id)->assertNotFound();
        $this->assertSame(1, SupplierDocument::count());
    }

    public function test_reminders_are_sent_once_per_stage_and_only_to_the_owner(): void
    {
        Mail::fake();
        $u = $this->user();
        $other = $this->user();
        $s = $this->supplier($u);
        $d = SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $s->id, 'type' => 'ifs', 'valid_until' => now('Europe/Vienna')->addDays(25)->toDateString()]);
        SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $s->id, 'type' => 'bio', 'valid_until' => now('Europe/Vienna')->addDays(300)->toDateString()]);   // weit weg: keine Mail

        $this->assertSame(1, app(SupplierDocReminder::class)->run());
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo($u->email) && ! $m->hasTo($other->email));
        $this->assertSame(0, app(SupplierDocReminder::class)->run());   // gleiche Stufe: nicht noch einmal

        $d->update(['valid_until' => now('Europe/Vienna')->addDays(5)->toDateString()]);
        $this->assertSame(1, app(SupplierDocReminder::class)->run());   // nächste Stufe (7 Tage)
        $d->update(['valid_until' => now('Europe/Vienna')->subDays(2)->toDateString()]);
        $this->assertSame(1, app(SupplierDocReminder::class)->run());   // abgelaufen
        $this->assertSame(0, app(SupplierDocReminder::class)->run());
    }

    public function test_deleting_a_supplier_removes_its_documents_and_briefing_names_expiring_ones(): void
    {
        $u = $this->user();
        $s = $this->supplier($u);
        SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $s->id, 'type' => 'ifs', 'valid_until' => now()->addDays(10)->toDateString()]);
        $this->assertSame(1, count(SupplierDocs::expiringFor($u->id)));
        $this->assertSame([], SupplierDocs::expiringFor($u->id + 999));
        $this->actingAs($u)->delete('/app/lieferanten/meine/'.$s->id)->assertRedirect();
        $this->assertSame(0, SupplierDocument::count());
    }
}
