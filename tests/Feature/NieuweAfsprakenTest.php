<?php

namespace Tests\Feature;

use App\Models\Bestelling;
use App\Models\ContactBericht;
use App\Models\Pakket;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Tests voor de afspraken van december: tijdvakken, bezorgen, catering en inkoopprijs. */
class NieuweAfsprakenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
        config(['hapenhop.mail_pauze' => 0]);
    }

    /** Standaard bestelgegevens: ophalen, eerste tijdvak, volgende donderdag */
    private function gegevens(array $extra = []): array
    {
        return $extra + [
            'naam' => 'Test Klant',
            'email' => 'klant@example.com',
            'telefoon' => '0612345678',
            'gewenste_datum' => now()->next('Thursday')->toDateString(),
            'tijdslot' => config('hapenhop.tijdsloten')[0],
            'levering' => 'ophalen',
        ];
    }

    private function broodje(): Product
    {
        return Product::create(['naam' => 'Broodje Test', 'prijs' => 4.00, 'bestelbaar' => true, 'actief' => true]);
    }

    public function test_tijdvakken_zijn_per_kwartier_van_12_tot_14_uur(): void
    {
        $sloten = config('hapenhop.tijdsloten');

        $this->assertCount(8, $sloten);
        $this->assertSame('12.00 - 12.15 uur', $sloten[0]);
        $this->assertSame('13.45 - 14.00 uur', $sloten[7]);
    }

    public function test_een_tijdvak_is_vol_na_vijf_bestellingen(): void
    {
        $wagen = ['winkelwagen' => [Pakket::firstOrFail()->id => 1]];

        for ($i = 0; $i < 5; $i++) {
            $this->withSession($wagen)->post(route('bestellen.store'), $this->gegevens())->assertSessionHasNoErrors();
        }

        // De zesde bestelling in hetzelfde kwartier wordt geweigerd
        $this->withSession($wagen)->post(route('bestellen.store'), $this->gegevens())->assertSessionHasErrors('tijdslot');
        $this->assertSame(5, Bestelling::count());

        // Het formulier laat het volle tijdvak grijs zien, een ander kwartier kan nog wel
        $this->withSession($wagen)->get(route('bestellen.create'))->assertSee('(vol)');
        $this->withSession($wagen)
            ->post(route('bestellen.store'), $this->gegevens(['tijdslot' => config('hapenhop.tijdsloten')[1]]))
            ->assertSessionHasNoErrors();
    }

    public function test_losse_broodjes_kunnen_niet_bezorgd_worden(): void
    {
        $adres = ['levering' => 'bezorgen', 'straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht'];
        $pakket = Pakket::firstOrFail();
        $broodje = $this->broodje();

        // Pakket + los broodje: bezorgen staat uit en wordt geweigerd
        $wagen = ['winkelwagen' => [$pakket->id => 1, 'p' . $broodje->id => 1]];
        $this->withSession($wagen)->get(route('bestellen.create'))->assertSee('Alleen pakketten kunnen we bezorgen');
        $this->withSession($wagen)->post(route('bestellen.store'), $this->gegevens($adres))->assertSessionHasErrors('levering');
        $this->assertSame(0, Bestelling::count());

        // Alleen een pakket: bezorgen mag wel
        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $this->gegevens($adres))
            ->assertSessionHasNoErrors();
        $this->assertSame('bezorgen', Bestelling::sole()->levering);
    }

    public function test_catering_vraagt_altijd_een_adres_zonder_afstandsgrens(): void
    {
        $aanvraag = [
            'naam' => 'Fatima', 'email' => 'fatima@example.com', 'telefoon' => '0612345678', 'datum' => now()->addWeek()->toDateString(),
            'personen' => 20, 'gelegenheid' => 'werk',
        ];

        $this->post(route('catering.store'), $aanvraag)->assertSessionHasErrors(['straat', 'postcode', 'plaats']);

        $this->post(route('catering.store'), $aanvraag + ['straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('succes');

        $bericht = ContactBericht::sole()->bericht;
        $this->assertStringContainsString('Bezorgadres: Kerkstraat 1, 3511 AB Utrecht', $bericht);
        // Geen bezorgkosten op de site: die bespreken de beheerders zelf
        $this->assertStringNotContainsString('Bezorgkosten', $bericht);

        // Ook een adres ver weg mag (geen limiet van 10 km zoals bij pakketten)
        config(['hapenhop.bezorging.max_km' => 1]);
        $this->post(route('catering.store'), $aanvraag + ['straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht'])
            ->assertSessionHasNoErrors();
    }

    public function test_inkoopprijs_wordt_bewaard_en_winst_staat_op_het_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $pakket = Pakket::firstOrFail();
        $pakket->update(['prijs' => 10.00, 'inkoopprijs' => 6.00]);

        $this->withSession(['winkelwagen' => [$pakket->id => 2]])->post(route('bestellen.store'), $this->gegevens());
        $bestelling = Bestelling::sole();

        // Later gecorrigeerde inkoopprijs verandert de oude bestelling niet
        $pakket->update(['inkoopprijs' => 7.00]);
        $this->assertEquals(6.00, $bestelling->regels->first()->inkoopprijs);
        $this->assertEquals(8.00, $bestelling->winst);

        // Afgerond (soft deleted) = telt mee in omzet en winst van deze maand
        $bestelling->update(['status' => 'verzonden']);
        $bestelling->delete();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Winst (deze maand)')
            ->assertSee('€ 8,00');
    }

    public function test_beheerder_kan_inkoopprijs_invullen(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $pakket = Pakket::firstOrFail();

        $this->actingAs($admin)->put(route('admin.pakketten.update', $pakket), [
            'naam' => $pakket->naam, 'prijs' => 12.50, 'inkoopprijs' => 7.25, 'actief' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(7.25, $pakket->fresh()->inkoopprijs);
    }
}