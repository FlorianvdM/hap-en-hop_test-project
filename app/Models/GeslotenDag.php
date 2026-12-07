<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Een donderdag waarop Hap & Hop dicht is. Op die dag kan niemand bestellen. */
class GeslotenDag extends Model
{
    protected $table = 'gesloten_dagen';

    protected $fillable = [
        'datum',
        'reden', // bijvoorbeeld "Kerst" (optioneel)
    ];

    protected $casts = [
        'datum' => 'date',
    ];

    /** De datums (Y-m-d) die vanaf vandaag dicht zijn, voor het bestelformulier */
    public static function komendeDatums(): array
    {
        return self::whereDate('datum', '>=', today())
            ->orderBy('datum')
            ->get()
            ->map(fn ($dag) => $dag->datum->format('Y-m-d'))
            ->all();
    }
}
