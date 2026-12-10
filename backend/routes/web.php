<?php

use App\Http\Controllers\BrandController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Eén brand als data of als pagina, afhankelijk van de Accept-header. Enkel codes zoals WF000042.
Route::get('/brand/{code}', BrandController::class)
    ->where('code', 'WF[0-9]{6}')
    ->name('brand');
