<?php

use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\FireCaseController;
use App\Http\Controllers\Api\V1\LookupController;
use Illuminate\Support\Facades\Route;

// Alle routes staan onder /api/v1. Er is geen login: alles is publiek.
Route::prefix('v1')->name('v1.')->middleware('throttle:api')->group(function () {
    // De branden voor de kaart, als GeoJSON.
    Route::get('fire-cases/geojson', [FireCaseController::class, 'geojson'])->name('fire-cases.geojson');

    // Eén brand. whereNumber zorgt dat /fire-cases/geojson hier nooit terechtkomt.
    Route::get('fire-cases/{id}', [FireCaseController::class, 'show'])
        ->whereNumber('id')
        ->name('fire-cases.show');

    // De vaste lijsten voor de filters.
    Route::prefix('lookups')->name('lookups.')->group(function () {
        Route::get('provinces', [LookupController::class, 'provinces'])->name('provinces');
        Route::get('municipalities', [LookupController::class, 'municipalities'])->name('municipalities');
        Route::get('causes', [LookupController::class, 'causes'])->name('causes');
        Route::get('vegetations', [LookupController::class, 'vegetations'])->name('vegetations');
    });

    // De lijst met RSS-feeds, voor de pagina /feeds. De feeds zelf zijn bestanden in public/feeds/.
    Route::get('feeds', FeedController::class)->name('feeds');
});
