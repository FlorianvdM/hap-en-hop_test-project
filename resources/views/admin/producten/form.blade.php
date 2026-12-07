@extends('layouts.admin')

@section('title', ($product->exists ? 'Product wijzigen' : 'Product toevoegen') . ' | Hap & Hop')
@section('paginatitel')
    {{ $product->exists ? 'Product wijzigen' : 'Product toevoegen' }}
@endsection

@section('content')
    <form class="formulier" method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('admin.producten.update', $product) : route('admin.producten.store') }}">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <label for="naam">Naam *</label>
        <input type="text" id="naam" name="naam" value="{{ old('naam', $product->naam) }}" required>
        @error('naam')
        <div class="fout">{{ $message }}</div> @enderror

        <label for="beschrijving">Korte beschrijving</label>
        <input type="text" id="beschrijving" name="beschrijving" value="{{ old('beschrijving', $product->beschrijving) }}">
        @error('beschrijving')
        <div class="fout">{{ $message }}</div> @enderror

        <label for="allergenen">Allergenen</label>
        <input type="text" id="allergenen" name="allergenen" maxlength="255" value="{{ old('allergenen', $product->allergenen) }}"
            placeholder="Bijvoorbeeld: gluten, melk, ei, sesam">
        @error('allergenen') <div class="fout">{{ $message }}</div> @enderror
        <p class="muted">Staat bij het product op de website. Leeg = er staat niets.</p>

        <label for="prijs">Prijs (&euro;) *</label>
        <input type="number" id="prijs" name="prijs" step="0.01" min="0" value="{{ old('prijs', $product->prijs) }}"
            required>
        @error('prijs')
        <div class="fout">{{ $message }}</div> @enderror
        <p class="muted">Is het product bestelbaar? Dan is dit de vaste prijs per stuk. Producten die niet bestelbaar zijn,
            staan niet op de website.</p>

        {{-- Inkoopprijs: alleen voor beheerders, nodig voor de winst op het dashboard --}}
        <label for="inkoopprijs">Inkoopprijs (&euro;)</label>
        <input type="number" id="inkoopprijs" name="inkoopprijs" step="0.01" min="0" value="{{ old('inkoopprijs', $product->inkoopprijs) }}"
               placeholder="Wat Hap & Hop er zelf voor betaalt">
        @error('inkoopprijs') <div class="fout">{{ $message }}</div> @enderror
        <p class="muted">Alleen zichtbaar voor beheerders. Hiermee rekent het dashboard de winst uit. Leeg = de hele prijs telt als winst.
            Pas je de inkoopprijs later aan, dan blijven oude bestellingen hun oude inkoopprijs houden.</p>

        <label for="voorraad">Voorraad (aantal beschikbaar)</label>
        <input type="number" id="voorraad" name="voorraad" min="0" max="99999" step="1"
            value="{{ old('voorraad', $product->voorraad) }}" placeholder="Leeg = onbeperkt">
        @error('voorraad')
        <div class="fout">{{ $message }}</div> @enderror

        <label for="afbeelding">Afbeelding (jpg, png of webp, maximaal 4 MB)</label>
        @if ($product->afbeeldingUrl())
            <img src="{{ $product->afbeeldingUrl() }}" alt="Huidige afbeelding van {{ $product->naam }}" width="120"
                style="border-radius: 8px; display: block; margin-bottom: 8px;">
            <p class="muted">Kies een nieuw bestand om de afbeelding te vervangen.</p>
        @endif
        <input type="file" id="afbeelding" name="afbeelding" accept="image/jpeg,image/png,image/webp">
        @error('afbeelding')
        <div class="fout">{{ $message }}</div> @enderror

        <label class="vinkje">
            <input type="hidden" name="bestelbaar" value="0">
            <input type="checkbox" name="bestelbaar" value="1" @checked((bool) old('bestelbaar', $product->bestelbaar))>
            Bestelbaar (klanten kunnen dit product in de winkelwagen leggen)
        </label>
        @error('bestelbaar')
        <div class="fout">{{ $message }}</div> @enderror

        <label class="vinkje">
            <input type="hidden" name="actief" value="0">
            <input type="checkbox" name="actief" value="1" @checked((bool) old('actief', $product->actief))>
            Zichtbaar op de website
        </label>
        @error('actief')
        <div class="fout">{{ $message }}</div> @enderror

        <div class="acties" style="margin-top: 20px;">
            <button type="submit" class="knop">Opslaan</button>
            <a class="knop knop-licht" href="{{ route('admin.producten.index') }}">Annuleren</a>
        </div>
    </form>
@endsection