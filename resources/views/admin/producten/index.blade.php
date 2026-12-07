@extends('layouts.admin')

{{-- In de code heet dit "producten", voor de beheerders "Broodjes" (net als op de website) --}}
@section('title', 'Broodjes | Hap & Hop')
@section('paginatitel', 'Broodjes')
@section('subtitel')
    Bestelbare broodjes staan op de pagina Broodjes, met een vaste prijs en een knop "In winkelwagen". Broodjes die niet bestelbaar zijn staan niet op de website.
@endsection

@section('acties')
    <a class="knop knop-licht" href="{{ route('producten') }}" target="_blank" rel="noopener">Bekijk pagina Broodjes</a>
    <a class="knop" href="{{ route('admin.producten.create') }}">Broodje toevoegen</a>
@endsection

@section('content')
    @if ($producten->isEmpty())
        <p>Er zijn nog geen broodjes.</p>
    @else
        <div class="tabel-wrap">
            <table class="tabel-kaarten">
                <thead>
                    <tr>
                        <th>Naam</th>
                        <th>Beschrijving</th>
                        <th>Prijs</th>
                        <th>Voorraad</th>
                        <th>Bestelbaar</th>
                        <th>Zichtbaar</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($producten as $product)
                        <tr>
                            <td data-label="Naam"><strong>{{ $product->naam }}</strong></td>
                            <td data-label="Beschrijving">{{ $product->beschrijving }}</td>
                            <td data-label="Prijs">&euro; {{ number_format($product->prijs, 2, ',', '.') }}</td>
                            <td data-label="Voorraad">{{ $product->voorraadBeperkt() ? $product->voorraad : 'Onbeperkt' }}</td>
                            <td data-label="Bestelbaar">{{ $product->bestelbaar ? 'Ja' : 'Nee' }}</td>
                            <td data-label="Zichtbaar">
                                <span class="status {{ $product->actief ? 'status-zichtbaar' : 'status-verborgen' }}">
                                    {{ $product->actief ? 'Zichtbaar' : 'Verborgen' }}
                                </span>
                            </td>
                            <td data-label="">
                                <div class="acties">
                                    <a class="knop knop-klein knop-licht"
                                        href="{{ route('admin.producten.edit', $product) }}">Wijzigen</a>
                                    <form method="POST" action="{{ route('admin.producten.destroy', $product) }}"
                                        data-bevestig-titel="Broodje verwijderen?"
                                        data-bevestig="Weet je zeker dat je dit broodje wilt verwijderen?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knop knop-klein knop-gevaar">Verwijderen</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection