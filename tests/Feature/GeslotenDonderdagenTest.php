<?php

namespace Tests\Feature;

use App\Models\GeslotenDag;
use App\Models\Pakket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Tests voor het dicht zetten van donderdagen (bijvoorbeeld kerst). */
class GeslotenDonderdagenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
        config(['hapenhop.mail_pauze' => 0]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_beheerder_kan_een_donderdag_dicht_en_weer_open_zetten(): void
    {
        $donderdag = now()->next('Thursday')->addWeek()->toDateString();

        $this->actingAs($this->admin())
            ->post(route('admin.gesloten.store'), ['datum' => $donderdag, 'reden' => 'Kerst'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('succes');

        $dag = GeslotenDag::sole();
        $this->assertSame('Kerst', $dag->reden);

        $this->actingAs($this->admin())->get(route('admin.instellingen'))
            ->assertSee('Gesloten donderdagen')
            ->assertSee('Kerst');

        $this->actingAs($this->admin())->delete(route('admin.gesloten.destroy', $dag));
        $this->assertSame(0, GeslotenDag::count());
    }

    public function test_alleen_donderdagen_in_de_toekomst(): void
    {
        $admin = $this->admin();

        // Een vrijdag mag niet
        $this->actingAs($admin)
            ->post(route('admin.gesloten.store'), ['datum' => now()->next('Friday')->toDateString()])
            ->assertSessionHasErrors('datum');

        // Een donderdag in het verleden ook niet
        $this->actingAs($admin)
            ->post(route('admin.gesloten.store'), ['datum' => now()->previous('Thursday')->toDateString()])
            ->assertSessionHasErrors('datum');
    }

    public function test_gesloten_donderdag_staat_niet_in_het_bestelformulier_en_is_niet_te_kiezen(): void
    {
        $dicht = now()->next('Thursday')->addWeek();
        GeslotenDag::create(['datum' => $dicht->toDateString(), 'reden' => 'Kerst']);
        $wagen = ['winkelwagen' => [Pakket::firstOrFail()->id => 1]];

        // In het formulier staat de dag niet als keuze, wel de melding dat we dicht zijn
        $this->withSession($wagen)->get(route('bestellen.create'))
            ->assertOk()
            ->assertDontSee('value="' . $dicht->toDateString() . '"', false)
            ->assertSee('we zijn dicht op');

        // Ook met een trucje lukt bestellen op die dag niet
        $this->withSession($wagen)->post(route('bestellen.store'), [
            'naam' => 'Test', 'email' => 'test@example.com', 'telefoon' => '0612345678',
            'gewenste_datum' => $dicht->toDateString(), 'tijdslot' => config('hapenhop.tijdsloten')[0], 'levering' => 'ophalen',
        ])->assertSessionHasErrors('gewenste_datum');
    }

    public function test_er_blijven_acht_open_donderdagen_te_kiezen(): void
    {
        GeslotenDag::create(['datum' => now()->next('Thursday')->addWeek()->toDateString()]);

        $dagen = \App\Http\Controllers\BestellingController::besteldagen(collect());

        $this->assertCount(8, $dagen);
    }
}
