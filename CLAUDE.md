# Hap & Hop – projectinstructies voor Claude Code

Webshop voor de cateraar Hap & Hop (Houten en omgeving): pakketten bestellen, winkelwagen, beheerderspaneel.
Schoolproject van Flo (MBO Utrecht, BE-Backend).

## Stack
- Laravel 13, PHP 8.4 of hoger, MySQL (InnoDB), Blade-views.
- Geen Tailwind of Vite: één eigen stijlblad, `public/css/style.css` (klanten en beheer). Lettertypen (Cormorant Garamond en Figtree) staan in `public/fonts/`.
- Sessies, cache en wachtrij gebruiken de database.
- Mail lokaal via Mailtrap (gratis sandbox). Instellingen staan in `config/hapenhop.php` en `.env`.

## Commando's
- Server starten: `php artisan serve`
- Tests: `php artisan test` (draait op SQLite in het geheugen en raakt de echte database niet aan)
- Database opnieuw opbouwen (alleen lokaal, wist alles): `php artisan migrate:fresh --seed`
- Caches leegmaken na wijzigingen: `php artisan optimize:clear`
- Mails op de achtergrond (alleen met HAPHOP_MAIL_WACHTRIJ=true): `php artisan queue:work --tries=3`

## Werkafspraken
- Schrijf antwoorden, commentaar en teksten op de website in het Nederlands, met "je" als aanspreekvorm.
- Lees of wijzig `.env` nooit en zet geen wachtwoorden of sleutels in code, chat of commits.
- Draai `php artisan test` na elke wijziging en herstel fouten voordat je klaar meldt.
- Vraag eerst toestemming voor: migraties op een bestaande database, `migrate:fresh`, bestanden verwijderen,
  `composer require` of `composer update`, en elke `git commit` of `git push`.
- Houd wijzigingen klein en leg kort uit wat je veranderde en waarom.

## Structuur
- Controllers: `app/Http/Controllers` (beheer: `Admin*Controller`). Modellen: `app/Models`.
- Hulpklassen: `app/Support` (`Winkelwagen`, `Onderhoud`). Eigen validatieregels: `app/Rules`.
- Views: `resources/views`. Herbruikbare onderdelen in `resources/views/components`
  (`<x-header />`, `<x-icon />`, `<x-favicon />`, ...). Layouts: `layouts/app` (publiek) en `layouts/admin`.
- Verwijderknoppen in het beheer gebruiken `data-bevestig="..."` op het formulier (eigen pop-up).
  Zet daar alleen vaste tekst in, nooit klantgegevens.
- Meldingen: `->with('fout', '...')` komt in de pop-up, `->with('succes', '...')` verdwijnt na 4 seconden.

## Bedrijfsregels (niet veranderen zonder overleg)
- Een bestelling bestaat uit regels (`bestelregels`) met de prijs van het moment van bestellen.
- Bestelling verwijderen: status `verzonden` wordt soft deleted en telt mee in de omzet (maand van verwijderen).
  Andere statussen worden definitief verwijderd en tellen nooit mee.
  Status `klaar` (klaar om op te halen of klaar voor bezorging) is een tussenstap en telt dus niet mee.
  De keuken zet de status (nieuw, in behandeling, klaar) op de keukenpagina; `verzonden` kan alleen daarna, met de knop bij Bestellingen.
  De klant krijgt één mail: bij ophalen bij `klaar`, bij bezorgen bij `verzonden`.
- Een beheerder kan zichzelf of een andere beheerder niet verwijderen (eerst de rol wijzigen).
- Een pakket met bestelregels kan niet worden verwijderd, alleen verborgen.
  Een bericht verwijderen kan pas nadat het gelezen is.
- Onderhoudsmodus (Instellingen): bezoekers krijgen een 404, beheerders en `/login` blijven bereikbaar.
  De schakelaar staat in `storage/app/private/onderhoud.flag` (niet in Git).
- Tabellen moeten InnoDB zijn (afgedwongen in `config/database.php`).
- Tijdvakken: per kwartier van 12.00 tot 14.00 uur, maximaal 5 bestellingen per kwartier (`max_per_tijdslot`).
  Afgeronde (soft deleted) bestellingen tellen mee, definitief verwijderde niet.
- Alleen pakketten kunnen bezorgd worden. Zit er een los broodje in de winkelwagen, dan alleen ophalen
  (klant neemt zelf contact op als hij het toch bezorgd wil hebben).
- Catering wordt altijd bezorgd, zonder afstandsgrens: het cateringformulier vraagt een adres.
  De bezorgkosten spreken de beheerders zelf met de klant af (niet op de site).
- Telefoon en e-mail zijn verplicht bij bestellen, catering en contact (regel: `app/Rules/Telefoonnummer.php`,
  alleen Nederlandse nummers). Inloggen en registreren blijven alleen met e-mail.
- Keuken: per donderdag een rooster met een kolom per tijdvak (ook lege). Oude bestellingen zonder tijdvak
  staan in de kolom "Zonder tijdvak". Stijl in `public/css/keuken.css`.
- Gesloten donderdagen (Instellingen, tabel `gesloten_dagen`): die dag staat niet in het bestelformulier
  en is ook niet te kiezen via een trucje. Er blijven altijd 8 open donderdagen te kiezen.
- Inkoopprijs: pakketten en producten hebben een inkoopprijs (alleen voor beheerders). De bestelregel bewaart
  de inkoopprijs van het moment van bestellen. Winst = verkoopprijs min inkoopprijs, zonder bezorgkosten.

## Nog te doen
- Bezorgkosten: het echte bedrag (nu voorlopig € 2,50 in `config/hapenhop.php`, of `HAPHOP_BEZORGKOSTEN` in `.env`)
  en eventueel een bedrag waarboven bezorgen gratis is. Wacht op Hap & Hop.
- Online betalen met Mollie (iDEAL | Wero): wacht tot Hap & Hop een geregistreerd bedrijf (KvK) is.
  Verzin nooit bedrijfsgegevens.
- Online zetten (hosting), als allerlaatste stap.

## Herinnering voor Flo vóór het online zetten
Herinner Flo hier actief aan zodra het over hosting of livegang gaat:
- `.env`: `APP_DEBUG=false`, `APP_ENV=production`, eigen databasegebruiker met sterk wachtwoord,
  echte `APP_URL` en een echt afzenderadres.
- `HAPHOP_MAIL_PAUZE` weghalen en de wachtrij (`queue:work`) op de server regelen.
- Het standaard beheerwachtwoord (`admin@hapenhop.nl`) wijzigen.
- QR-code: `HAPHOP_QR_URL=https://<domein>/pakketten` in `.env` (of de echte `APP_URL`), daarna bij Instellingen
  controleren dat de gele waarschuwing weg is en de QR-code opnieuw downloaden.
- Het standaardadres `info@haphop.nl` in `config/hapenhop.php` aanpassen aan het gekozen domein (haphop.nl is bezet).
- `.env` staat nooit op GitHub. De onderhoudsmodus staat uit.
- Privacyverklaring nalopen (o.a. dieetwensen zoals halal, en Mollie).