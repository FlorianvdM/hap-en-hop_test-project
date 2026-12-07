<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminGebruikerController;
use App\Http\Controllers\AdminGeslotenDagController;
use App\Http\Controllers\AdminPakketController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminTeamlidController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BestellingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MijnBestellingenController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PakketController;
use App\Http\Controllers\WachtwoordController;
use App\Http\Controllers\WinkelwagenController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;

// Publiek
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/info', [PageController::class, 'info'])->name('info');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('/veelgestelde-vragen', [PageController::class, 'vragen'])->name('vragen');
Route::get('/voorwaarden', [PageController::class, 'voorwaarden'])->name('voorwaarden');
// De pagina met broodjes. De naam van de route blijft 'producten', zodat alle links blijven werken.
Route::get('/broodjes', [PageController::class, 'producten'])->name('producten');
// Het oude adres stuurt door naar het nieuwe (301 = blijvend verhuisd, ook voor Google)
Route::permanentRedirect('/producten', '/broodjes');
Route::get('/catering', [PageController::class, 'catering'])->name('catering');
Route::post('/catering', [ContactController::class, 'catering'])
    ->middleware('throttle:5,1')
    ->name('catering.store');
Route::get('/wie-zijn-wij', [PageController::class, 'wieZijnWij'])->name('wie-zijn-wij');
Route::get('/pakketten', [PakketController::class, 'index'])->name('pakketten.index');

// Winkelwagen en bestellen
Route::get('/winkelwagen', [WinkelwagenController::class, 'index'])->name('winkelwagen.index');
Route::post('/winkelwagen/{pakket}', [WinkelwagenController::class, 'toevoegen'])->name('winkelwagen.toevoegen');
Route::patch('/winkelwagen/{pakket}', [WinkelwagenController::class, 'wijzigen'])->name('winkelwagen.wijzigen');
Route::delete('/winkelwagen/{pakket}', [WinkelwagenController::class, 'verwijderen'])->name('winkelwagen.verwijderen');

// Producten (bijvoorbeeld losse broodjes) in de winkelwagen
Route::post('/winkelwagen/product/{product}', [WinkelwagenController::class, 'productToevoegen'])->name('winkelwagen.product.toevoegen');
Route::patch('/winkelwagen/product/{product}', [WinkelwagenController::class, 'productWijzigen'])->name('winkelwagen.product.wijzigen');
Route::delete('/winkelwagen/product/{product}', [WinkelwagenController::class, 'productVerwijderen'])->name('winkelwagen.product.verwijderen');

Route::get('/bestellen', [BestellingController::class, 'create'])->name('bestellen.create');
Route::post('/bestellen', [BestellingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('bestellen.store');
// Bezorgkosten uitrekenen tijdens het invullen (maximaal 30 keer per minuut, om misbruik te voorkomen)
Route::get('/bezorgkosten', [BestellingController::class, 'bezorgkosten'])
    ->middleware('throttle:30,1')
    ->name('bezorgkosten');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Inloggen, registreren en wachtwoord vergeten (alleen voor niet-ingelogde bezoekers)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/registreren', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registreren', [AuthController::class, 'register'])->middleware('throttle:5,1');

    Route::get('/wachtwoord-vergeten', [WachtwoordController::class, 'aanvragen'])->name('password.request');
    Route::post('/wachtwoord-vergeten', [WachtwoordController::class, 'versturen'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/wachtwoord-resetten/{token}', [WachtwoordController::class, 'formulier'])->name('password.reset');
    Route::post('/wachtwoord-resetten', [WachtwoordController::class, 'bijwerken'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

// Voor ingelogde gebruikers
Route::middleware('auth')->group(function () {
    Route::get('/mijn-bestellingen', [MijnBestellingenController::class, 'index'])->name('mijn-bestellingen');

    // Eigen account verwijderen (met wachtwoord ter bevestiging)
    Route::get('/account-verwijderen', [AuthController::class, 'showAccountVerwijderen'])->name('account.verwijderen.bevestig');
    Route::delete('/account', [AuthController::class, 'accountVerwijderen'])
        ->middleware('throttle:5,1')
        ->name('account.verwijderen');

    // Uitloggen met bevestigingspagina
    Route::get('/uitloggen', [AuthController::class, 'showLogout'])->name('logout.confirm');
    Route::post('/uitloggen', [AuthController::class, 'logout'])->name('logout');
});

// Alleen voor admins
Route::middleware(['auth', IsAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/bestellingen', [AdminController::class, 'bestellingen'])->name('bestellingen');
        Route::get('/keuken', [AdminController::class, 'keuken'])->name('keuken');
        Route::get('/bestellingen/export', [AdminController::class, 'bestellingenExport'])->name('bestellingen.export');
        Route::patch('/bestellingen/{bestelling}', [AdminController::class, 'bestellingStatus'])->name('bestellingen.status');
        Route::delete('/bestellingen/{bestelling}', [AdminController::class, 'bestellingVerwijderen'])->name('bestellingen.verwijderen');

        Route::get('/berichten', [AdminController::class, 'berichten'])->name('berichten');
        Route::patch('/berichten/{bericht}', [AdminController::class, 'berichtGelezen'])->name('berichten.gelezen');
        Route::delete('/berichten/{bericht}',[AdminController::class, 'berichtVerwijderen'])->name('berichten.verwijderen');

        Route::get('/instellingen', [AdminController::class, 'instellingen'])->name('instellingen');
        Route::post('/instellingen/onderhoud', [AdminController::class, 'onderhoudWisselen'])->name('onderhoud');
        Route::get('/instellingen/qr-code', [AdminController::class, 'qrCode'])->name('qr');
        // Donderdagen dicht zetten (bijvoorbeeld kerst) en weer open zetten
        Route::post('/instellingen/gesloten', [AdminGeslotenDagController::class, 'store'])->name('gesloten.store');
        Route::delete('/instellingen/gesloten/{geslotenDag}', [AdminGeslotenDagController::class, 'destroy'])->name('gesloten.destroy');

        Route::resource('pakketten', AdminPakketController::class)
            ->except('show')
            ->parameters(['pakketten' => 'pakket']);

        Route::resource('producten', AdminProductController::class)
            ->except('show')
            ->parameters(['producten' => 'product']);

        Route::resource('reviews', AdminReviewController::class)
            ->except('show');

        Route::resource('team', AdminTeamlidController::class)
            ->except('show');

        Route::resource('gebruikers', AdminGebruikerController::class)
            ->only(['index', 'edit', 'update', 'destroy'])
            ->parameters(['gebruikers' => 'gebruiker']);
    });

// Altijd als laatste: onbekende pagina's tonen de eigen 404-pagina
Route::fallback(function () {
    abort(404);
});