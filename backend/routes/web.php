<?php

use App\Http\Controllers\ActivityPubController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\RssController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Eén brand als data of als pagina, afhankelijk van de Accept-header. Enkel codes zoals WF000042.
Route::get('/brand/{code}', BrandController::class)
    ->where('code', 'WF[0-9]{6}')
    ->name('brand');

// De RSS-feeds, met ETag en 304 (zie RssController). Zonder de middleware van web: een feed heeft geen
// sessie of cookies nodig, en met een cookie erbij zou een proxy hem niet mogen bewaren.
Route::withoutMiddleware('web')->name('feeds.')->group(function () {
    // Een eigen feed met filters in de URL. Die kost een SPARQL-query, daarom dezelfde rem als de API.
    Route::get('/feeds/eigen.xml', [RssController::class, 'custom'])->middleware('throttle:api')->name('custom');

    // Een vaste feed, bv. /feeds/alle.xml of /feeds/gemeente/genk.xml.
    Route::get('/feeds/{path}', [RssController::class, 'show'])->where('path', '.+\.xml')->name('show');
});

// ActivityPub: de branden als account in de fediverse (zie ActivityPubController).
Route::get('/.well-known/webfinger', [ActivityPubController::class, 'webfinger'])->name('webfinger');

Route::prefix('/ap/'.config('wildfire.activitypub.username'))->name('activitypub.')->group(function () {
    Route::get('/', [ActivityPubController::class, 'actor'])->name('actor');
    Route::get('/outbox', [ActivityPubController::class, 'outbox'])->name('outbox');
    Route::get('/followers', [ActivityPubController::class, 'followers'])->name('followers');

    // Een andere server stuurt hier berichten naartoe. Die heeft geen CSRF-token, de HTTP-handtekening
    // bewijst wie het stuurt.
    Route::post('/inbox', [ActivityPubController::class, 'inbox'])
        ->withoutMiddleware(ValidateCsrfToken::class)
        ->middleware('throttle:30,1')
        ->name('inbox');
});
