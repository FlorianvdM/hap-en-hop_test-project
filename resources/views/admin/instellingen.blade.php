@extends('layouts.admin')

@section('title', 'Instellingen | Hap & Hop')
@section('paginatitel', 'Instellingen')
@section('subtitel')
    Je bent ingelogd als beheerder. Hier heb je toegang tot alle functies.
@endsection

@section('content')
    <div class="profiel-kaart">
        <div class="avatar">
            <x-icon name="user" :size="28" />
        </div>
        <div>
            <h2>{{ auth()->user()->name }}</h2>
            <p class="muted">Volledige toegang tot het systeem.</p>
            <a class="knop" href="#profiel">Profiel bekijken</a>
        </div>
    </div>

    <section id="profiel" class="profiel-details">
        <h2>Profiel</h2>
        <dl>
            <dt>Naam</dt>
            <dd>{{ auth()->user()->name }}</dd>

            <dt>E-mailadres</dt>
            <dd>{{ auth()->user()->email }}</dd>

            <dt>Account aangemaakt</dt>
            <dd>{{ auth()->user()->created_at->format('d-m-Y') }}</dd>
        </dl>
    </section>

    <section class="profiel-details" style="max-width: 760px;">
        <h2>Alle beheerders</h2>
        <p class="muted" style="margin-bottom: 12px;">
            Deze accounts hebben volledige toegang tot het beheer. De rol van een account wijzig je onder
            <a href="{{ route('admin.gebruikers.index') }}">Gebruikers</a>.
        </p>

        <div class="tabel-wrap" style="margin-bottom: 0;">
            <table class="tabel-kaarten">
                <thead>
                    <tr>
                        <th>Naam</th>
                        <th>E-mailadres</th>
                        <th>Aangemaakt</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($beheerders as $beheerder)
                        <tr>
                            <td data-label="Naam">
                                {{ $beheerder->name }}
                                @if ($beheerder->is(auth()->user()))
                                    <span class="muted">(jij)</span>
                                @endif
                            </td>
                            <td data-label="E-mailadres">{{ $beheerder->email }}</td>
                            <td data-label="Aangemaakt">{{ $beheerder->created_at->format('d-m-Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="profiel-details" style="max-width: 760px;">
        <h2>Onderhoudsmodus</h2>
        <p class="muted" style="margin-bottom: 12px;">
            Staat de onderhoudsmodus aan, dan zien alle bezoekers een 404-pagina, op elke pagina van de website.
            Jij en andere ingelogde beheerders blijven de website gewoon zien. De inlogpagina blijft bereikbaar,
            zodat je jezelf nooit buitensluit.
        </p>

        <p style="margin-bottom: 12px;">
            Status:
            @if ($onderhoud)
                <span class="status status-nieuw">Onderhoudsmodus aan</span>
            @else
                <span class="status status-zichtbaar">Website bereikbaar</span>
            @endif
        </p>

        <form method="POST" action="{{ route('admin.onderhoud') }}"
              @unless ($onderhoud)
                  data-bevestig-titel="Onderhoudsmodus aanzetten?"
                  data-bevestig="Alle bezoekers zien dan een 404-pagina. Jij blijft als beheerder toegang houden tot de website."
                  data-bevestig-knop="Aanzetten"
              @endunless>
            @csrf
            <button type="submit" class="knop">
                {{ $onderhoud ? 'Onderhoudsmodus uitzetten' : 'Onderhoudsmodus aanzetten' }}
            </button>
        </form>
    </section>

    {{-- Donderdagen dicht zetten: die kunnen klanten dan niet meer kiezen in het bestelformulier --}}
    <section class="profiel-details" style="max-width: 760px;">
        <h2>Gesloten donderdagen</h2>
        <p class="muted" style="margin-bottom: 12px;">
            Zijn jullie op een donderdag dicht, bijvoorbeeld met kerst? Zet hem hier dicht. Klanten kunnen die dag dan
            niet meer kiezen, en in het bestelformulier staat dat jullie dicht zijn.
        </p>

        <form method="POST" action="{{ route('admin.gesloten.store') }}" class="acties" style="margin-bottom: 16px; align-items: flex-end;">
            @csrf
            <div>
                <label for="gesloten-datum">Donderdag</label>
                <input type="date" id="gesloten-datum" name="datum" value="{{ old('datum') }}"
                       min="{{ now()->format('Y-m-d') }}" required>
            </div>
            <div>
                <label for="gesloten-reden">Reden (optioneel)</label>
                <input type="text" id="gesloten-reden" name="reden" value="{{ old('reden') }}" maxlength="100"
                       placeholder="Bijvoorbeeld: Kerst">
            </div>
            <button type="submit" class="knop">Dicht zetten</button>
        </form>
        @error('datum') <div class="fout" style="margin-bottom: 12px;">{{ $message }}</div> @enderror
        @error('reden') <div class="fout" style="margin-bottom: 12px;">{{ $message }}</div> @enderror

        @if ($geslotenDagen->isEmpty())
            <p class="muted">Er staan geen donderdagen dicht.</p>
        @else
            <div class="tabel-wrap" style="margin-bottom: 0;">
                <table class="tabel-kaarten">
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Reden</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($geslotenDagen as $geslotenDag)
                            <tr>
                                <td data-label="Datum">{{ ucfirst($geslotenDag->datum->locale('nl')->translatedFormat('l j F Y')) }}</td>
                                <td data-label="Reden">{{ $geslotenDag->reden ?: '-' }}</td>
                                <td data-label="">
                                    <form method="POST" action="{{ route('admin.gesloten.destroy', $geslotenDag) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knop knop-klein knop-licht">Weer open zetten</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="profiel-details" style="max-width: 760px;">
        <h2>QR-code naar de bestelpagina</h2>
        <p class="muted" style="margin-bottom: 12px;">
            Voor op flyers, de toonbank of de bus. Wie hem scant, komt meteen bij de pakketten.
            Het bestand is een SVG: dat blijft scherp op elk formaat en kun je zo naar een drukker sturen.
        </p>

        @if ($qrLokaal)
            <p class="melding waarschuwing" style="margin: 0 0 12px;">
                Deze QR-code wijst nog naar je eigen computer en werkt dus niet op de telefoon van een klant.
                Hij klopt pas als de website online staat met het echte adres.
            </p>
        @endif

        {{-- De SVG komt uit onze eigen code (alleen het adres zit erin), daarom ongefilterd --}}
        <div class="qr-code">{!! $qrSvg !!}</div>

        <p style="margin: 12px 0;">Leidt naar: <a href="{{ $qrUrl }}" target="_blank" rel="noopener">{{ $qrUrl }}</a></p>

        <a class="knop" href="{{ route('admin.qr') }}">
            <x-icon name="download" :size="18" /> QR-code downloaden
        </a>
    </section>
@endsection
