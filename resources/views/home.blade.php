@extends('layouts.app')

@section('title', 'Home | Hap & Hop')
{{-- Tekst onder de titel in Google en bij het delen van de link (WhatsApp, Facebook), met het motto erin --}}
@section('beschrijving', 'Hap & Hop, jouw smaakvolle tussenstop. Verse broodjes, pakketten en catering in Houten. Elke donderdag broodjes: bestel voor 10.30 uur.')

@section('hero')
    <section class="hero">
        <div class="wrap hero-inner">
            <div>
                {{-- Het motto van Hap & Hop (uit hun eerste TikTok-post) --}}
                <p class="motto">Jouw smaakvolle tussenstop</p>
                <h1>Verse broodjes en heerlijke catering in Houten</h1>
                <p class="lead">
                    Elke donderdag verse broodjes: bestel voor 10.30 uur en haal ze op tussen 12.00 en 14.00 uur. Pakketten bezorgen we ook.
                    Catering voor een feest of op het werk kan ook op andere dagen.
                </p>

                <div class="hero-knoppen">
                    <a class="knop knop-goud" href="{{ route('pakketten.index') }}">Bekijk de pakketten</a>
                    <a class="knop knop-rand" href="{{ route('catering') }}">Catering op maat</a>
                </div>

                <ul class="feiten">
                    <li><x-icon name="truck" /> Afhalen, pakketten ook bezorgen</li>
                    <li><x-icon name="credit-card" /> Pin, contant of op factuur</li>
                    <li><x-icon name="clock" /> Donderdag: bestellen voor 10.30</li>
                </ul>
            </div>

            <div class="hero-merk">
                <img src="{{ asset('images/logo-volledig.png') }}" alt="Logo van Hap &amp; Hop">
            </div>
        </div>
    </section>
@endsection

@section('breed')
    {{-- Zo bestel je: een echte volgorde, daarom met nummers --}}
    <section class="sectie">
        <div class="wrap">
            <div class="sectie-kop">
                <div>
                    <h2>Zo bestel je</h2>
                    <p>In drie stappen staat je lunch klaar.</p>
                </div>
            </div>

            <div class="stappen">
                <div class="stap">
                    <div class="stap-nr">1</div>
                    <h3>Kies je pakket of broodjes</h3>
                    <p>Bekijk de pakketten en losse broodjes en leg ze in de winkelwagen.</p>
                </div>
                <div class="stap">
                    <div class="stap-nr">2</div>
                    <h3>Vul je gegevens in</h3>
                    <p>Kies een donderdag en een tijdvak, en of je zelf ophaalt of een pakket laat bezorgen. Geef je dieetwensen door.</p>
                </div>
                <div class="stap">
                    <div class="stap-nr">3</div>
                    <h3>Wij maken het vers klaar</h3>
                    <p>Je krijgt meteen een bevestiging per e-mail. Op de dag zelf staat alles op tijd klaar, of bezorgen we je pakket.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($reviews->isNotEmpty())
        <section class="sectie sectie-wit">
            <div class="wrap">
                <div class="sectie-kop">
                    <div>
                        <h2>Wat klanten zeggen</h2>
                    </div>
                </div>

                <div class="reviews">
                    @foreach ($reviews as $review)
                        <figure class="review">
                            <div class="sterren" aria-label="{{ $review->beoordeling }} van de 5 sterren">
                                {{ str_repeat('★', $review->beoordeling) }}{{ str_repeat('☆', 5 - $review->beoordeling) }}
                            </div>
                            <blockquote>{{ $review->tekst }}</blockquote>
                            <figcaption>{{ $review->naam }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="sectie">
        <div class="wrap">
            <div class="cta">
                <div>
                    <h2>Ook voor speciale gelegenheden</h2>
                    <p>Neem contact met ons op voor de mogelijkheden.</p>
                </div>
                <a class="knop knop-goud" href="{{ route('contact') }}">Contact opnemen</a>
            </div>
        </div>
    </section>
@endsection