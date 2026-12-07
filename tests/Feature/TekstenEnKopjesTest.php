<?php

namespace Tests\Feature;

use App\Mail\BestellingBevestiging;
use App\Models\Bestelling;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tests voor de gelijkgetrokken kopjes, het nieuwe webadres en de bevestigingsmail. */
class TekstenEnKopjesTest extends TestCase
{
    use RefreshDatabase;

    public function test_broodjes_staan_op_het_nieuwe_adres_en_het_oude_stuurt_door(): void
    {
        $this->get('/broodjes')->assertOk()->assertSee('Onze broodjes');
        // 301 = blijvend verhuisd
        $this->get('/producten')->assertRedirect('/broodjes')->assertStatus(301);
    }

    public function test_beheer_noemt_producten_broodjes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('admin.producten.index'))
            ->assertOk()
            ->assertSee('Broodje toevoegen')
            ->assertDontSee('Product toevoegen');

        $this->actingAs($admin)->get(route('admin.instellingen'))
            ->assertSee('<h1>Instellingen</h1>', false);
    }

    public function test_bevestigingsmail_noemt_adres_en_betalen(): void
    {
        $bestelling = Bestelling::create([
            'naam' => 'Test', 'email' => 'test@example.com', 'gewenste_datum' => now()->next('Thursday'),
            'levering' => 'ophalen', 'dieetwensen' => ['halal'], 'status' => 'nieuw',
        ]);

        // De mail als HTML maken, zonder hem echt te versturen
        $html = (new BestellingBevestiging($bestelling))->render();

        $this->assertStringContainsString(e(config('hapenhop.adres')), $html);
        $this->assertStringContainsString('pin, contant of op factuur', $html);
        $this->assertStringContainsString('Halal', $html);
    }
}