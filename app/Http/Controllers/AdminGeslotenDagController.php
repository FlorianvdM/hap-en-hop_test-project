<?php

namespace App\Http\Controllers;

use App\Models\Bestelling;
use App\Models\GeslotenDag;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Donderdagen dicht zetten en weer open zetten (bij Instellingen in het beheer) */
class AdminGeslotenDagController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            // Vanaf vandaag, alleen donderdagen en niet twee keer dezelfde dag
            'datum' => [
                'required',
                'date',
                'after_or_equal:today',
                'unique:gesloten_dagen,datum',
                function ($attribute, $value, $fail) {
                    if (! Carbon::parse($value)->isThursday()) {
                        $fail('Kies een donderdag: alleen op donderdag kun je bestellen.');
                    }
                },
            ],
            'reden' => ['nullable', 'string', 'max:100'],
        ]);

        GeslotenDag::create($data);

        $melding = 'Donderdag ' . Carbon::parse($data['datum'])->format('d-m-Y') . ' staat dicht. Klanten kunnen die dag niet meer kiezen.';

        // Staan er al bestellingen voor die dag? Dan moeten de beheerders die klanten zelf bellen.
        $aantal = Bestelling::whereDate('gewenste_datum', $data['datum'])->count();
        if ($aantal > 0) {
            $melding .= " Let op: er staan al {$aantal} bestelling(en) voor die dag. Neem contact op met die klanten.";
        }

        return back()->with('succes', $melding);
    }

    public function destroy(GeslotenDag $geslotenDag)
    {
        $geslotenDag->delete();

        return back()->with('succes', 'Donderdag ' . $geslotenDag->datum->format('d-m-Y') . ' staat weer open.');
    }
}
