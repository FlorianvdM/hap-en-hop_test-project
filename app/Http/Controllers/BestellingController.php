<?php

namespace App\Http\Controllers;

use App\Mail\BestellingBevestiging;
use App\Mail\NieuweBestelling;
use App\Models\Bestelling;
use App\Models\GeslotenDag;
use App\Models\Pakket;
use App\Models\Product;
use App\Rules\Telefoonnummer;
use App\Support\Bezorging;
use App\Support\Winkelwagen;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class BestellingController extends Controller
{
    public const DIEETWENSEN = [
        'vegetarisch' => 'Vegetarisch',
        'veganistisch' => 'Veganistisch',
        'halal' => 'Halal',
        'glutenvrij' => 'Glutenvrij',
        'lactosevrij' => 'Lactosevrij',
        'notenallergie' => 'Notenallergie',
    ];

    public function create()
    {
        $regels = Winkelwagen::regels();

        if ($regels->isEmpty()) {
            return redirect()
                ->route('pakketten.index')
                ->with('succes', 'Je winkelwagen is leeg. Kies eerst een pakket.');
        }

        $besteldagen = self::besteldagen($regels);

        return view('bestellen.create', [
            'regels' => $regels,
            'besteldagen' => $besteldagen,
            'totaal' => Winkelwagen::totaal($regels),
            'dieetwensen' => self::DIEETWENSEN,
            'tijdsloten' => config('hapenhop.tijdsloten'),
            // Per donderdag de tijdvakken die al vol zitten (die worden grijs in het formulier)
            'volleSloten' => self::volleSloten($besteldagen),
            // Bezorgen kan alleen als er alleen pakketten in de winkelwagen zitten
            'bezorgenMogelijk' => self::alleenPakketten($regels),
            // Om klanten te laten weten waarom een donderdag ontbreekt
            'geslotenDagen' => GeslotenDag::whereDate('datum', '>=', today())->orderBy('datum')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $regels = Winkelwagen::regels();

        if ($regels->isEmpty()) {
            return redirect()
                ->route('pakketten.index')
                ->with('succes', 'Je winkelwagen is leeg. Kies eerst een pakket.');
        }

        $data = $request->validate([
            'naam' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            // Verplicht: dan kan Hap & Hop bellen als er iets is (bijvoorbeeld de bezorger voor een dichte deur)
            'telefoon' => ['required', 'string', 'max:30', new Telefoonnummer],
            // Alleen een donderdag uit de lijst
            'gewenste_datum' => ['required', Rule::in(self::besteldagen($regels))],
            'tijdslot' => ['required', Rule::in(config('hapenhop.tijdsloten'))],
            'levering' => ['required', Rule::in(['ophalen', 'bezorgen'])],
            'straat' => ['required_if:levering,bezorgen', 'nullable', 'string', 'max:150'],
            'postcode' => ['required_if:levering,bezorgen', 'nullable', 'string', 'max:10'],
            'plaats' => ['required_if:levering,bezorgen', 'nullable', 'string', 'max:100'],
            'dieetwensen' => ['nullable', 'array'],
            'dieetwensen.*' => ['string', Rule::in(array_keys(self::DIEETWENSEN))],
            'opmerking' => ['nullable', 'string', 'max:1000'],
        ]);

        // Losse broodjes bezorgen we niet. Ook controleren in de code, want het formulier kun je omzeilen.
        if ($data['levering'] === 'bezorgen' && ! self::alleenPakketten($regels)) {
            return back()->withErrors([
                'levering' => 'Losse broodjes kunnen we niet bezorgen. Kies voor ophalen, of neem contact met ons op als je ze toch bezorgd wilt hebben.',
            ])->withInput();
        }

        // Zit het gekozen tijdvak al vol? Dan moet de klant een ander tijdvak kiezen.
        $vol = self::volleSloten([$data['gewenste_datum']])[$data['gewenste_datum']] ?? [];

        if (in_array($data['tijdslot'], $vol, true)) {
            return back()->withErrors([
                'tijdslot' => 'Dit tijdvak zit helaas vol. Kies een ander tijdvak of een andere donderdag.',
            ])->withInput();
        }

        // Bij bezorgen rekenen we de kosten uit op basis van de afstand (nooit een bedrag uit het formulier gebruiken)
        $data['bezorgkosten'] = 0;

        if ($data['levering'] === 'bezorgen') {
            try {
                $data['bezorgkosten'] = Bezorging::bereken($data['straat'], $data['postcode'], $data['plaats'])['kosten'];
            } catch (DomainException $e) {
                return back()->withErrors(['straat' => $e->getMessage()])->withInput();
            }
        }

        try {
            $bestelling = DB::transaction(function () use ($data, $regels, $request) {
                $this->boekVoorraadAf($regels);

                return $this->maakBestelling($data, $regels, $request);
            });
        } catch (DomainException $e) {
            return redirect()->route('winkelwagen.index')->with('fout', $e->getMessage());
        }

        Winkelwagen::leegmaken();

        $bevestigingVerstuurd = $this->verstuurMails($bestelling->load('regels'));

        $melding = $bevestigingVerstuurd
            ? 'Bedankt voor je bestelling! Je ontvangt een bevestiging per e-mail en we nemen zo snel mogelijk contact met je op.'
            : 'Bedankt voor je bestelling! We nemen zo snel mogelijk contact met je op.';

        return redirect()
            ->route('pakketten.index')
            ->with('succes', $melding);
    }

    /**
     * Rekent de bezorgkosten uit terwijl de klant het formulier invult (wordt aangeroepen door public/js/site.js).
     * Geeft bijvoorbeeld {"km": 4, "kosten": 4.5, "tekst": "€ 4,50"} terug, of {"fout": "..."} met status 422.
     */
    public function bezorgkosten(Request $request)
    {
        $data = $request->validate([
            'straat' => ['required', 'string', 'max:150'],
            'postcode' => ['required', 'string', 'max:10'],
            'plaats' => ['required', 'string', 'max:100'],
        ]);

        try {
            $bezorging = Bezorging::bereken($data['straat'], $data['postcode'], $data['plaats']);
        } catch (DomainException $e) {
            return response()->json(['fout' => $e->getMessage()], 422);
        }

        return response()->json($bezorging + [
            'tekst' => '€ ' . number_format($bezorging['kosten'], 2, ',', '.'),
        ]);
    }

    /**
     * Broodjes en pakketten zijn er alleen op donderdag. Losse broodjes kun je bestellen tot 10.30 uur op de dag zelf.
     * Geeft de donderdagen die je kunt kiezen (Y-m-d).
     * Een pakket moet minstens een dag van tevoren besteld worden, dus dan valt vandaag af.
     * shortcut: alleen de komende 8 open donderdagen, verder vooruit kan via het contactformulier.
     * Gesloten donderdagen (bij Instellingen) tellen niet mee.
     */
    public static function besteldagen($regels): array
    {
        $nu = now();
        $vandaagKan = $nu->isThursday()
            && $nu->format('H:i') < '10:30'
            && ! $regels->contains('soort', 'pakket');

        $dag = $vandaagKan ? $nu->copy()->startOfDay() : $nu->copy()->next('Thursday');

        // Donderdagen die de beheerders dicht hebben gezet (Instellingen), slaan we over
        $gesloten = GeslotenDag::komendeDatums();

        $dagen = [];
        // Maximaal een jaar vooruit kijken, zodat dit nooit oneindig doorloopt
        for ($i = 0; $i < 52 && count($dagen) < 8; $i++) {
            $datum = $dag->copy()->addWeeks($i)->format('Y-m-d');

            if (! in_array($datum, $gesloten, true)) {
                $dagen[] = $datum;
            }
        }

        return $dagen;
    }

    /** True als er alleen pakketten in de winkelwagen zitten (en dus geen losse broodjes). */
    public static function alleenPakketten($regels): bool
    {
        return $regels->every(fn ($regel) => $regel->soort === 'pakket');
    }

    /**
     * Zoekt per donderdag de tijdvakken die vol zitten (max_per_tijdslot in config/hapenhop.php).
     * Geeft bijvoorbeeld ['2026-12-10' => ['12.00 - 12.15 uur']] terug.
     * Afgeronde (soft deleted) bestellingen tellen ook mee, definitief verwijderde niet.
     */
    public static function volleSloten(array $dagen): array
    {
        $max = (int) config('hapenhop.max_per_tijdslot');

        $bestellingen = Bestelling::withTrashed()
            ->whereDate('gewenste_datum', '>=', min($dagen))
            ->whereNotNull('tijdslot')
            ->get(['gewenste_datum', 'tijdslot']);

        $vol = [];

        // Eerst per dag groeperen, daarna per tijdvak tellen
        foreach ($bestellingen->groupBy(fn ($bestelling) => $bestelling->gewenste_datum->format('Y-m-d')) as $dag => $opDezeDag) {
            foreach ($opDezeDag->countBy('tijdslot') as $slot => $aantal) {
                if ($aantal >= $max) {
                    $vol[$dag][] = $slot;
                }
            }
        }

        return $vol;
    }

    /**
     * Controleert de voorraad en boekt die af, voor pakketten en producten.
     * Ze worden vergrendeld, zodat twee klanten tegelijk niet allebei het laatste exemplaar kunnen kopen.
     * Gooit een DomainException als er te weinig is.
     */
    private function boekVoorraadAf($regels): void
    {
        // De id's van de pakketten en producten in de winkelwagen
        $pakketIds = $regels->where('soort', 'pakket')->map(fn ($regel) => $regel->item->id)->all();
        $productIds = $regels->where('soort', 'product')->map(fn ($regel) => $regel->item->id)->all();

        $pakketten = Pakket::whereIn('id', $pakketIds)->lockForUpdate()->get()->keyBy('id');
        $producten = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

        // Eerst alles controleren...
        foreach ($regels as $regel) {
            $item = $this->actueel($regel, $pakketten, $producten);

            if ($item->voorraadBeperkt() && $item->voorraad < $regel->aantal) {
                throw new DomainException($item->voorraad <= 0
                    ? "{$item->naam} is helaas uitverkocht. Verwijder het uit je winkelwagen om verder te gaan."
                    : "Er zijn nog maar {$item->voorraad} van {$item->naam} beschikbaar. Pas het aantal aan om verder te gaan.");
            }
        }

        // ...en pas daarna de voorraad verlagen
        foreach ($regels as $regel) {
            $item = $this->actueel($regel, $pakketten, $producten);

            if ($item->voorraadBeperkt()) {
                $item->decrement('voorraad', $regel->aantal);
            }
        }
    }

    /** Zoekt het vergrendelde pakket of product dat bij een winkelwagenregel hoort. */
    private function actueel($regel, $pakketten, $producten): Pakket|Product
    {
        return $regel->soort === 'pakket'
            ? $pakketten[$regel->item->id]
            : $producten[$regel->item->id];
    }

    private function maakBestelling(array $data, $regels, Request $request): Bestelling
    {
        $bestelling = Bestelling::create([
            'user_id' => $request->user()?->id,
            'naam' => $data['naam'],
            'email' => $data['email'],
            'telefoon' => $data['telefoon'],
            'gewenste_datum' => $data['gewenste_datum'],
            'tijdslot' => $data['tijdslot'],
            'levering' => $data['levering'],
            // Een adres bewaren we alleen als er echt bezorgd wordt
            'straat' => $data['levering'] === 'bezorgen' ? $data['straat'] : null,
            'postcode' => $data['levering'] === 'bezorgen' ? $data['postcode'] : null,
            'plaats' => $data['levering'] === 'bezorgen' ? $data['plaats'] : null,
            'bezorgkosten' => $data['bezorgkosten'],
            'dieetwensen' => $data['dieetwensen'] ?? [],
            'opmerking' => $data['opmerking'] ?? null,
            'status' => 'nieuw',
        ]);

        foreach ($regels as $regel) {
            // Een regel hoort bij een pakket OF een product; de naam, prijs en inkoopprijs bewaren we van dit moment
            $bestelling->regels()->create([
                'pakket_id' => $regel->soort === 'pakket' ? $regel->item->id : null,
                'product_id' => $regel->soort === 'product' ? $regel->item->id : null,
                'pakket_naam' => $regel->item->naam,
                'aantal' => $regel->aantal,
                'prijs' => $regel->item->prijs,
                'inkoopprijs' => $regel->item->inkoopprijs,
            ]);
        }

        return $bestelling;
    }

    /**
     * Stuurt de bevestiging naar de klant en de melding naar Hap & Hop.
     * Gaat het mailen mis, dan blijft de bestelling gewoon bestaan en komt de fout in het logboek.
     * Geeft terug of de bevestiging aan de klant is verstuurd (of klaargezet in de wachtrij).
     */
    private function verstuurMails(Bestelling $bestelling): bool
    {
        $pauze = (int) config('hapenhop.mail_pauze');

        // Op de achtergrond versturen: de klant hoeft niet te wachten, een losse "queue worker" verstuurt de mails.
        // De melding voor Hap & Hop wordt met vertraging klaargezet (zie HAPHOP_MAIL_PAUZE).
        if (config('hapenhop.mail_wachtrij')) {
            try {
                Mail::to($bestelling->email)->queue(new BestellingBevestiging($bestelling));
                Mail::to(config('hapenhop.bestelmelding_naar'))->later(now()->addSeconds($pauze), new NieuweBestelling($bestelling));

                return true;
            } catch (Throwable $e) {
                report($e);

                return false;
            }
        }

        $bevestigingVerstuurd = false;

        try {
            Mail::to($bestelling->email)->send(new BestellingBevestiging($bestelling));
            $bevestigingVerstuurd = true;
        } catch (Throwable $e) {
            report($e);
        }

        // Testomgevingen zoals de gratis Mailtrap-sandbox weigeren twee mails vlak na elkaar.
        // Met HAPHOP_MAIL_PAUZE in .env wachten we even voordat de tweede mail wordt verstuurd.
        if ($pauze > 0) {
            sleep($pauze);
        }

        try {
            Mail::to(config('hapenhop.bestelmelding_naar'))->send(new NieuweBestelling($bestelling));
        } catch (Throwable $e) {
            report($e);
        }

        return $bevestigingVerstuurd;
    }
}