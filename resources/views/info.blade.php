@extends('layouts.app')

@section('title', 'Info | Hap & Hop')
@section('beschrijving', 'Openingstijd, bezorgen, afhalen en betalen bij Hap & Hop in Houten.')

@section('kop')
    <x-pagina-kop titel="Informatie">
        Hier vind je alles wat je moet weten over onze service, bezorging en bestelling.
    </x-pagina-kop>
@endsection

@section('content')
    <div class="info-raster">
        <x-info-blok icon="clock" titel="Openingstijd">
            Elke donderdag verse broodjes: voor 10.30 uur besteld, tussen 12.00 en 14.00 uur ophalen. Pakketten kunnen we ook bezorgen.<br>
            Catering op andere dagen is ook mogelijk!
        </x-info-blok>

        {{-- Alleen pakketten en catering worden bezorgd, losse broodjes niet --}}
        <x-info-blok icon="truck" titel="Bezorgen & afhalen">
            Ophalen kan op {{ config('hapenhop.adres') }}
            (<a href="{{ config('hapenhop.route') }}" target="_blank" rel="noopener noreferrer">route plannen</a>).
            Pakketten bezorgen we in Houten en omgeving, catering bezorgen we altijd. Losse broodjes haal je zelf op.
        </x-info-blok>

        <x-info-blok icon="leaf" titel="Onze producten">
            Alles wordt vers en met veel aandacht bereid.
        </x-info-blok>

        <x-info-blok icon="credit-card" titel="Betalen">
            Je kunt bij ons betalen met pin, contant of op factuur (voor zakelijke klanten).
        </x-info-blok>
    </div>
@endsection