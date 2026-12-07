<?php

namespace Tests\Feature;

use App\Mail\BestellingVerzonden;
use App\Models\Bestelling;
use App\Models\Pakket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KeukenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@hapenhop.nl')->firstOrFail();
    }

    private function bestelling(string $naam, string $status, int $aantal, array $dieet = [], string $datum = '+3 days'): Bestelling
    {
        $pakket = Pakket::firstOrFail();

        $bestelling = Bestelling::create([
            'naam' => $naam,
            'email' => strtolower($naam) . '@example.com',
            'gewenste_datum' => now()->modify($datum),
            'status' => $status,
            'dieetwensen' => $dieet,
        ]);

        $bestelling->regels()->create([
            'pakket_id' => $pakket->id,
            'pakket_naam' => 'Testpakket',
            'aantal' => $aantal,
            'prijs' => 10,
        ]);

        return $bestelling;
    }

    public function test_keuken_telt_openstaande_bestellingen_per_pakket_en_toont_dieetwensen(): void
    {
        $this->bestelling('Anna', 'nieuw', 2, ['halal']);
        $this->bestelling('Bram', 'in behandeling', 3);
        $this->bestelling('Klaas', 'verzonden', 9);

        $this->actingAs($this->admin())
            ->get(route('admin.keuken'))
            ->assertOk()
            ->assertSee('<strong>5&times;</strong> Testpakket', false)
            ->assertSee('Halal')
            ->assertSee('Anna')
            ->assertDontSee('Klaas');
    }

    public function test_keuken_kan_de_status_kiezen_maar_niet_verzonden(): void
    {
        $this->bestelling('Anna', 'klaar', 1);

        $this->actingAs($this->admin())
            ->get(route('admin.keuken'))
            ->assertSee('Anna')
            ->assertSee('<select name="status"', false)
            ->assertSee('Klaar voor bezorging')
            ->assertDontSee('value="verzonden"', false);
    }

    public function test_keuken_is_alleen_voor_admins(): void
    {
        $this->get(route('admin.keuken'))->assertRedirect();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.keuken'))
            ->assertForbidden();
    }

    public function test_klant_krijgt_een_mail_bij_verzonden_maar_niet_bij_herhaling(): void
    {
        Mail::fake();
        $bestelling = $this->bestelling('Anna', 'klaar', 1);

        $this->actingAs($this->admin())
            ->patch(route('admin.bestellingen.status', $bestelling), ['status' => 'verzonden']);

        Mail::assertSent(BestellingVerzonden::class, fn ($mail) => $mail->hasTo('anna@example.com'));

        $this->actingAs($this->admin())
            ->patch(route('admin.bestellingen.status', $bestelling), ['status' => 'verzonden']);

        Mail::assertSent(BestellingVerzonden::class, 1);
    }

    public function test_mislukte_verzendmail_geeft_een_melding_in_plaats_van_een_foutpagina(): void
    {
        $bestelling = $this->bestelling('Anna', 'klaar', 1);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Mailserver weigert'));

        $this->actingAs($this->admin())
            ->from(route('admin.bestellingen'))
            ->patch(route('admin.bestellingen.status', $bestelling), ['status' => 'verzonden'])
            ->assertRedirect(route('admin.bestellingen'))
            ->assertSessionHas('fout');

        $this->assertSame('verzonden', $bestelling->fresh()->status);
    }

    public function test_mail_vermeldt_ophalen_of_bezorgen(): void
    {
        $ophalen = $this->bestelling('Anna', 'nieuw', 1);
        $ophalen->update(['levering' => 'ophalen']);
        $bezorgen = $this->bestelling('Bram', 'nieuw', 1);

        $this->assertStringContainsString('klaar om op te halen', (new BestellingVerzonden($ophalen))->render());
        $this->assertStringContainsString('verzonden en komt eraan', (new BestellingVerzonden($bezorgen))->render());
    }

    public function test_levering_is_verplicht_en_alleen_ophalen_of_bezorgen(): void
    {
        $pakket = Pakket::firstOrFail();
        $gegevens = [
            'naam' => 'Test', 'email' => 'test@example.com', 'telefoon' => '0612345678',
            'gewenste_datum' => now()->next('Thursday')->toDateString(),
            'tijdslot' => config('hapenhop.tijdsloten')[0],
        ];

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens)
            ->assertSessionHasErrors('levering');

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens + ['levering' => 'drone'])
            ->assertSessionHasErrors('levering');

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens + ['levering' => 'ophalen'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ophalen', Bestelling::firstOrFail()->levering);
    }

    public function test_bezorgen_vraagt_om_een_adres_en_ophalen_bewaart_er_geen(): void
    {
        $pakket = Pakket::firstOrFail();
        $gegevens = [
            'naam' => 'Test', 'email' => 'test@example.com', 'telefoon' => '0612345678',
            'gewenste_datum' => now()->next('Thursday')->toDateString(),
            'tijdslot' => config('hapenhop.tijdsloten')[0],
        ];

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens + ['levering' => 'bezorgen'])
            ->assertSessionHasErrors(['straat', 'postcode', 'plaats']);

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens + [
                'levering' => 'bezorgen', 'straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht',
            ])
            ->assertSessionHasNoErrors();

        $this->withSession(['winkelwagen' => [$pakket->id => 1]])
            ->post(route('bestellen.store'), $gegevens + [
                'levering' => 'ophalen', 'straat' => 'Nep 1', 'postcode' => '1', 'plaats' => 'Nep',
            ]);

        $this->assertSame('Kerkstraat 1', Bestelling::where('levering', 'bezorgen')->firstOrFail()->straat);
        $this->assertNull(Bestelling::where('levering', 'ophalen')->firstOrFail()->straat);
    }

    public function test_bezorgkosten_alleen_bij_bezorgen_en_in_het_totaal(): void
    {
        // Nep-adres ligt ongeveer 3,3 km hemelsbreed weg, x 1,3 = 4,3 km, naar boven afgerond 5 km.
        // 1,50 + 5 x 0,75 = 5,25
        config(['hapenhop.bezorging.starttarief' => 1.50, 'hapenhop.bezorging.per_km' => 0.75]);
        $pakket = Pakket::firstOrFail();
        $gegevens = ['naam' => 'Test', 'email' => 'test@example.com', 'telefoon' => '0612345678', 'gewenste_datum' => now()->next('Thursday')->toDateString(), 'tijdslot' => config('hapenhop.tijdsloten')[0]];

        // Ook als de klant zelf bezorgkosten meestuurt, telt alleen het bedrag dat de website uitrekent
        $this->withSession(['winkelwagen' => [$pakket->id => 1]])->post(route('bestellen.store'), $gegevens + [
            'levering' => 'bezorgen', 'straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht', 'bezorgkosten' => 0,
        ]);
        $this->withSession(['winkelwagen' => [$pakket->id => 1]])->post(route('bestellen.store'), $gegevens + ['levering' => 'ophalen', 'bezorgkosten' => 99]);

        $bezorgd = Bestelling::where('levering', 'bezorgen')->firstOrFail();
        $opgehaald = Bestelling::where('levering', 'ophalen')->firstOrFail();

        $this->assertEquals(5.25, $bezorgd->bezorgkosten);
        $this->assertEquals($pakket->prijs + 5.25, $bezorgd->totaal);
        $this->assertEquals(0, $opgehaald->bezorgkosten);
        $this->assertEquals($pakket->prijs, $opgehaald->totaal);
    }

    public function test_adresknop_staat_alleen_bij_bezorgen(): void
    {
        $bezorgen = $this->bestelling('Anna', 'nieuw', 1);
        $bezorgen->update(['levering' => 'bezorgen', 'straat' => 'Kerkstraat 1', 'postcode' => '3511 AB', 'plaats' => 'Utrecht']);
        $ophalen = $this->bestelling('Bram', 'nieuw', 1);
        $ophalen->update(['levering' => 'ophalen']);

        foreach (['admin.bestellingen', 'admin.keuken'] as $route) {
            $this->actingAs($this->admin())
                ->get(route($route))
                ->assertSee('Kerkstraat 1')
                ->assertSee('3511 AB Utrecht')
                ->assertSee('class="adres-details"', false);
        }

        $this->assertNull($ophalen->bezorgadres());
        $this->assertSame(1, substr_count(
            $this->actingAs($this->admin())->get(route('admin.keuken'))->getContent(),
            'class="adres-details"'
        ));
    }

    public function test_geen_mail_bij_andere_status(): void
    {
        Mail::fake();
        $bestelling = $this->bestelling('Anna', 'nieuw', 1);

        $this->actingAs($this->admin())
            ->patch(route('admin.bestellingen.status', $bestelling), ['status' => 'in behandeling']);

        Mail::assertNothingSent();
    }
}
