@extends('layouts.admin')

@section('title', 'Keuken | Hap & Hop')
@section('paginatitel', 'Keuken')
@section('subtitel', 'Het rooster per donderdag: elke kolom is een tijdvak van een kwartier. Bovenaan staat wat je in totaal moet maken. Zet een bestelling op Klaar als hij opgehaald of bezorgd kan worden.')

@section('acties')
    @if ($datum)
        <a class="knop knop-licht" href="{{ route('admin.keuken') }}">Alle dagen</a>
    @endif
    <button type="button" class="knop" onclick="window.print()">Afdrukken</button>
@endsection

@section('content')
    {{-- Eigen stijlblad voor het rooster (alleen nodig op deze pagina) --}}
    <link rel="stylesheet" href="{{ asset('css/keuken.css') }}">

    @php($max = config('hapenhop.max_per_tijdslot'))

    @forelse ($dagen as $dag)
        <section class="dag">
            <div class="dag-kop">
                <h2>{{ ucfirst($dag['datum']->locale('nl')->translatedFormat('l j F Y')) }}</h2>
                @unless ($datum)
                    <a class="knop knop-klein knop-licht geen-print" href="{{ route('admin.keuken', ['datum' => $dag['datum']->toDateString()]) }}">Alleen deze dag</a>
                @endunless
            </div>

            <div>
                <p class="muted" style="font-size: 14px; margin-bottom: 10px;">Totaal te maken</p>
                <ul class="maken">
                    @foreach ($dag['pakketten'] as $naam => $aantal)
                        <li><strong>{{ $aantal }}&times;</strong> {{ $naam }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Het rooster: een kolom per tijdvak, net als een schoolrooster. Op een smal scherm scroll je opzij. --}}
            <div class="rooster-wrap">
                <div class="rooster" style="--kolommen: {{ count($dag['kolommen']) }};">
                    @foreach ($dag['kolommen'] as $tijdvak => $bestellingen)
                        <div class="rooster-kolom">
                            <div class="rooster-kop">
                                <strong>{{ str_replace(' uur', '', $tijdvak) }}</strong>
                                {{-- Hoe vol is dit kwartier? Bij "Zonder tijdvak" geldt geen maximum. --}}
                                @if ($tijdvak === 'Zonder tijdvak')
                                    <span>{{ $bestellingen->count() }}</span>
                                @else
                                    <span class="{{ $bestellingen->count() >= $max ? 'vol' : '' }}">{{ $bestellingen->count() }}/{{ $max }}</span>
                                @endif
                            </div>

                            @forelse ($bestellingen as $bestelling)
                                {{-- data-status geeft de kaart een gekleurde rand (zie keuken.css) --}}
                                <article class="rooster-kaart" data-status="{{ str_replace(' ', '-', $bestelling->status) }}">
                                    <strong>#{{ $bestelling->id }} {{ $bestelling->naam }}</strong>

                                    <ul class="rooster-regels">
                                        @foreach ($bestelling->regels as $regel)
                                            <li>{{ $regel->aantal }}&times; {{ $regel->pakket_naam }}</li>
                                        @endforeach
                                    </ul>

                                    <div class="rooster-levering">
                                        @include('admin.partials.levering', ['bestelling' => $bestelling])
                                    </div>

                                    @if (! empty($bestelling->dieetwensen))
                                        <div>
                                            @foreach ($bestelling->dieetwensen as $wens)
                                                <span class="status dieet-label">{{ \App\Http\Controllers\BestellingController::DIEETWENSEN[$wens] ?? ucfirst($wens) }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($bestelling->opmerking)
                                        <p class="rooster-opmerking">{{ $bestelling->opmerking }}</p>
                                    @endif

                                    {{-- De keuken kiest nieuw, in behandeling of klaar. Verzonden kan alleen bij Bestellingen. --}}
                                    <form method="POST" action="{{ route('admin.bestellingen.status', $bestelling) }}" class="geen-print">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" aria-label="Status van bestelling #{{ $bestelling->id }}"
                                                class="status-select status-{{ str_replace(' ', '-', $bestelling->status) }}"
                                                onchange="this.form.submit()">
                                            @foreach (\App\Models\Bestelling::KEUKENSTATUSSEN as $status)
                                                <option value="{{ $status }}" @selected($bestelling->status === $status)>
                                                    {{ $bestelling->statusNaam($status) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </article>
                            @empty
                                <p class="rooster-leeg">Geen bestellingen</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Bezorglijst: alle adressen van deze dag, op volgorde van tijdvak --}}
            @if ($dag['bezorgen']->isNotEmpty())
                <div class="bezorglijst">
                    <h3>Bezorgen ({{ $dag['bezorgen']->count() }})</h3>
                    <ol>
                        @foreach ($dag['bezorgen'] as $bestelling)
                            <li>
                                <strong>{{ $bestelling->tijdslot ? str_replace(' uur', '', $bestelling->tijdslot) . ' · ' : '' }}#{{ $bestelling->id }} {{ $bestelling->naam }}</strong>
                                @if ($bestelling->telefoon)
                                    &middot; <a href="tel:{{ preg_replace('/[^+\d]/', '', $bestelling->telefoon) }}">{{ $bestelling->telefoon }}</a>
                                @endif
                                <address>{!! nl2br(e($bestelling->bezorgadres() ?? 'Geen adres opgegeven')) !!}</address>
                                <span class="muted">
                                    @foreach ($bestelling->regels as $regel)
                                        {{ $regel->aantal }}&times; {{ $regel->pakket_naam }}@unless ($loop->last), @endunless
                                    @endforeach
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </section>
    @empty
        <p>{{ $datum ? 'Er zijn geen openstaande bestellingen voor deze dag.' : 'Er zijn geen openstaande bestellingen.' }}</p>
    @endforelse
@endsection
