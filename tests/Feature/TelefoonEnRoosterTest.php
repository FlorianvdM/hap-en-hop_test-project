<?php

namespace Tests\Feature;

use App\Models\Bestelling;
use App\Models\ContactBericht;
use App\Models\Pakket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Tests voor telefoon verplicht en het keukenrooster per tijdvak. */
class TelefoonEnRoosterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
        config(['hapenhop.mail_pauze' => 0]);
    }

    private function bestelgegevens(array $extra = []): array
    {
        return $extra + [
            'naam' => 'Test Klant',
            'email' => 'klant@example.com',
            'telefoon' => '06 12345678',
            'gewenste_datum' => now()->next('Thursday')->toDateString(),
            'tijdslot' => config('hapenhop.tijdsloten')[0],
            'levering' => 'ophalen',
        ];
    }

    public function test_telefoon_is_verplicht_en_moet_een_echt_nummer_zijn(): void
    {
        $wagen = ['winkelwagen' => [Pakket::firstOrFail()->id => 1]];

        // Leeg of onzin wordt geweigerd
        $this->withSession($wagen)->post(route('bestellen.store'), $this->bestelgegevens(['telefoon' => '']))
            ->assertSessionHasErrors('telefoon');
        $this->withSession($wagen)->post(route('bestellen.store'), $this->bestelgegevens(['telefoon' => '123']))
            ->assertSessionHasErrors('telefoon');

        // Verschillende schrijfwijzen van een echt nummer mogen allemaal
        foreach (['0612345678', '06-12345678', '+31 6 12345678', '030 123 4567'] as $nummer) {
            $this->withSession($wagen)->post(route('bestellen.store'), $this->bestelgegevens(['telefoon' => $nummer]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(4, Bestelling::count());
    }

    public function test_contactformulier_vraagt_telefoon_en_beheer_kan_bellen(): void
    {
        $bericht = ['naam' => 'Sanne', 'email' => 'sanne@example.com', 'bericht' => 'Hebben jullie ook soep?'];

        $this->post(route('contact.store'), $bericht)->assertSessionHasErrors('telefoon');

        $this->post(route('contact.store'), $bericht + ['telefoon' => '06 98765432'])->assertSessionHasNoErrors();
        $this->assertSame('06 98765432', ContactBericht::sole()->telefoon);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.berichten'))
            ->assertSee('href="tel:0698765432"', false);
    }

    public function test_keuken_toont_een_kolom_per_tijdvak(): void
    {
        $donderdag = now()->next('Thursday');
        $tweedeSlot = config('hapenhop.tijdsloten')[1];

        Bestelling::create([
            'naam' => 'Roosterklant', 'email' => 'r@example.com', 'telefoon' => '0612345678',
            'gewenste_datum' => $donderdag, 'tijdslot' => $tweedeSlot, 'levering' => 'ophalen', 'status' => 'nieuw',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $html = $this->actingAs($admin)->get(route('admin.keuken'))->assertOk()->getContent();

        // Alle 8 kwartieren staan erin, ook de lege
        $this->assertSame(8, substr_count($html, 'class="rooster-kolom"'));
        $this->assertStringContainsString('12.15 - 12.30', $html);
        $this->assertStringContainsString('Roosterklant', $html);
        // Het tweede kwartier heeft 1 van de 5 plekken bezet
        $this->assertStringContainsString('1/' . config('hapenhop.max_per_tijdslot'), $html);
    }
}
