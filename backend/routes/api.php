<?php

use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\FireCaseController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\WebmentionController;
use Illuminate\Support\Facades\Route;

// Alle routes staan onder /api/v1. Er is geen login: alles is publiek.
Route::prefix('v1')->name('v1.')->middleware('throttle:api')->group(function () {
    // De branden voor de kaart, als GeoJSON.
    Route::get('fire-cases/geojson', [FireCaseController::class, 'geojson'])->name('fire-cases.geojson');

    // Eén brand. whereNumber zorgt dat /fire-cases/geojson hier nooit terechtkomt.
    Route::get('fire-cases/{id}', [FireCaseController::class, 'show'])
        ->whereNumber('id')
        ->name('fire-cases.show');

    // De graaf rond één brand (CONSTRUCT), voor de tekening op de brandpagina.
    Route::get('fire-cases/{id}/graph', [FireCaseController::class, 'graph'])
        ->whereNumber('id')
        ->name('fire-cases.graph');

    // Wat Wikidata over de gemeente van de brand weet (SERVICE in SPARQL).
    Route::get('fire-cases/{id}/wikidata', [FireCaseController::class, 'wikidata'])
        ->whereNumber('id')
        ->name('fire-cases.wikidata');

    // De snelste brandweerpost en de route naar de brand (OSRM).
    Route::get('fire-cases/{id}/route', [FireCaseController::class, 'route'])
        ->whereNumber('id')
        ->name('fire-cases.route');

    // De vaste lijsten voor de filters.
    Route::prefix('lookups')->name('lookups.')->group(function () {
        Route::get('provinces', [LookupController::class, 'provinces'])->name('provinces');
        Route::get('municipalities', [LookupController::class, 'municipalities'])->name('municipalities');
        Route::get('causes', [LookupController::class, 'causes'])->name('causes');
        Route::get('vegetations', [LookupController::class, 'vegetations'])->name('vegetations');
    });

    // De lijst met RSS-feeds, voor de pagina /feeds. De feeds zelf geeft RssController (routes/web.php).
    Route::get('feeds', FeedController::class)->name('feeds');
});

// Webmention ontvangen (POST /api/webmention). Elke brandpagina verwijst hiernaar met <link rel="webmention">.
// Hoogstens 10 per minuut per IP-adres: elke Webmention laat de server een pagina van buiten ophalen.
// Het antwoord is 202: de controle zelf loopt in de wachtrij (zie de job VerifyWebmention).
Route::post('webmention', [WebmentionController::class, 'store'])
    ->middleware('throttle:webmention')
    ->name('webmention');

// Wat er van een Webmention geworden is. Het adres staat in de Location-header van het antwoord hierboven.
Route::get('webmention/{id}', [WebmentionController::class, 'status'])
    ->where('id', '[0-9a-f]{16}')
    ->middleware('throttle:api')
    ->name('webmention.status');
