<?php

namespace App\Http\Controllers;

use App\Models\ContactBericht;
use App\Rules\Telefoonnummer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public const GELEGENHEDEN = [
        'werk' => 'Lunch op het werk',
        'verjaardag' => 'Verjaardag of feest',
        'vergadering' => 'Vergadering of training',
        'anders' => 'Iets anders',
    ];

    public function show()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        if ($this->isSpam($request)) {
            return $this->bedankt('contact');
        }

        $data = $request->validate([
            'naam' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            // Verplicht, zodat Hap & Hop altijd kan terugbellen
            'telefoon' => ['required', 'string', 'max:30', new Telefoonnummer],
            'bericht' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        ContactBericht::create($data);

        return $this->bedankt('contact');
    }

    /**
     * Cateringaanvraag: komt als bericht binnen bij de beheerders, met alle gegevens bij elkaar.
     * Catering wordt altijd bezorgd, dus het adres is verplicht. Er is geen afstandsgrens;
     * de bezorgkosten bespreken de beheerders zelf met de klant.
     */
    public function catering(Request $request)
    {
        if ($this->isSpam($request)) {
            return $this->bedankt('catering');
        }

        $data = $request->validate([
            'naam' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'telefoon' => ['required', 'string', 'max:30', new Telefoonnummer],
            'datum' => ['required', 'date', 'after:today'],
            'personen' => ['required', 'integer', 'min:1', 'max:1000'],
            'gelegenheid' => ['required', Rule::in(array_keys(self::GELEGENHEDEN))],
            'straat' => ['required', 'string', 'max:150'],
            'postcode' => ['required', 'string', 'max:10'],
            'plaats' => ['required', 'string', 'max:100'],
            'wensen' => ['nullable', 'string', 'max:1500'],
        ]);

        // Alle gegevens onder elkaar in één bericht voor de beheerders
        $regels = [
            'Cateringaanvraag',
            'Datum: ' . date('d-m-Y', strtotime($data['datum'])),
            'Aantal personen: ' . $data['personen'],
            'Gelegenheid: ' . self::GELEGENHEDEN[$data['gelegenheid']],
            'Bezorgadres: ' . $data['straat'] . ', ' . $data['postcode'] . ' ' . $data['plaats'],
        ];

        if (! empty($data['wensen'])) {
            $regels[] = '';
            $regels[] = 'Wensen: ' . $data['wensen'];
        }

        ContactBericht::create([
            'naam' => $data['naam'],
            'email' => $data['email'],
            'telefoon' => $data['telefoon'],
            'bericht' => implode("\n", $regels),
        ]);

        return $this->bedankt('catering');
    }

    /** Het onzichtbare veld "website" vullen alleen bots in. Die krijgen dezelfde melding, maar er wordt niets opgeslagen. */
    private function isSpam(Request $request): bool
    {
        return filled($request->input('website'));
    }

    private function bedankt(string $route)
    {
        return redirect()
            ->route($route)
            ->with('succes', 'Bedankt voor je bericht! We reageren zo snel mogelijk.');
    }
}