<?php

return [
    'naam' => 'Hap & Hop',

    // Contactadres op de website en in de privacyverklaring. Pas aan in .env (HAPHOP_EMAIL).
    'email' => env('HAPHOP_EMAIL', 'info@haphop.nl'),
    'adres' => 'Sleepboot 2, 3991 CN Houten',
    // Gewone link naar Google Maps (geen ingebouwde kaart, dus geen cookies van Google)
    'route' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode('Sleepboot 2, 3991 CN Houten'),
    // Adres in de QR-code (Instellingen in het beheer). Leeg = de pakketpagina op APP_URL.
    // Zet bij de livegang HAPHOP_QR_URL=https://<jouw-domein>/pakketten in .env.
    'qr_url' => env('HAPHOP_QR_URL'),

    'tiktok' => 'https://www.tiktok.com/@haphopcatering',
    'instagram' => 'https://www.instagram.com/haphopcatering',
    'facebook' => 'https://www.facebook.com/profile.php?id=61595299014970',

    // Zakelijk telefoonnummer op de website. Een ander nummer kan via HAPHOP_TELEFOON in .env.
    'telefoon' => env('HAPHOP_TELEFOON', '+31 6 10402693'),

    // KvK-nummer. Leeg laten zolang Hap & Hop niet is ingeschreven; dan toont de footer niets.
    // Zodra het bestaat zet je HAPHOP_KVK=12345678 in .env op de server.
    'kvk' => env('HAPHOP_KVK'),

    // Btw-identificatienummer (bijvoorbeeld NL123456789B01). Verplicht op de site zodra Hap & Hop het heeft.
    // Leeg laten zolang er geen is; dan toont de site niets. Zet het in .env met HAPHOP_BTW.
    'btw' => env('HAPHOP_BTW'),

    // Naar dit adres gaat de melding bij een nieuwe bestelling.
    // Staat HAPHOP_BESTELMELDING_NAAR niet in .env, dan gebruiken we het contactadres hierboven.
    'bestelmelding_naar' => env('HAPHOP_BESTELMELDING_NAAR', env('HAPHOP_EMAIL', 'Haphopcatering@outlook.com')),

    // Beheerder die de seeder aanmaakt (php artisan db:seed). Het wachtwoord staat alleen in .env.
    'admin_email' => env('HAPHOP_ADMIN_EMAIL', 'admin@hapenhop.nl'),
    'admin_wachtwoord' => env('HAPHOP_ADMIN_WACHTWOORD'),

    // Aantal seconden wachten tussen de twee bestelmails. Standaard 0 (niet wachten).
    // Zet HAPHOP_MAIL_PAUZE=11 in .env als je met de gratis Mailtrap-sandbox test.
    'mail_pauze' => (int) env('HAPHOP_MAIL_PAUZE', 0),

    // Mails op de achtergrond versturen (via de wachtrij), zodat de klant na het bestellen niet hoeft te wachten.
    // Zet HAPHOP_MAIL_WACHTRIJ=true in .env en laat 'php artisan queue:work' draaien.
    'mail_wachtrij' => (bool) env('HAPHOP_MAIL_WACHTRIJ', false),

    // Tijdvakken van een kwartier op donderdag, van 12.00 tot 14.00 uur, voor ophalen en bezorgen.
    'tijdsloten' => [
        '12.00 - 12.15 uur', '12.15 - 12.30 uur', '12.30 - 12.45 uur', '12.45 - 13.00 uur',
        '13.00 - 13.15 uur', '13.15 - 13.30 uur', '13.30 - 13.45 uur', '13.45 - 14.00 uur',
    ],

    // Zoveel bestellingen passen er in één tijdvak. Daarna is het tijdvak vol.
    'max_per_tijdslot' => (int) env('HAPHOP_MAX_PER_TIJDSLOT', 5),

    // Bezorgkosten op basis van de afstand vanaf het adres hierboven (zie app/Support/Bezorging.php).
    // Kosten = starttarief + aantal km x prijs per km. De km worden naar boven afgerond.
    'bezorging' => [
        'starttarief' => (float) env('HAPHOP_BEZORG_START', 1.50),
        'per_km' => (float) env('HAPHOP_BEZORG_PER_KM', 0.75),
        // Verder dan dit aantal km bezorgen we niet
        'max_km' => (int) env('HAPHOP_BEZORG_MAX_KM', 10),
        // Gratis sleutel van openrouteservice.org voor de echte afstand over de weg.
        // Zonder sleutel rekenen we hemelsbreed x de omrijfactor (een weg is nooit precies recht).
        'route_sleutel' => env('HAPHOP_ROUTE_SLEUTEL'),
        'omrijfactor' => 1.3,
    ],
];