<?php

use App\Http\Controllers\CompanyProfitController;
use App\Http\Controllers\DividendController;
use Illuminate\Support\Facades\Route;

Route::view('/docs', 'api-docs')->name('api.docs');
Route::get('/openapi.json', fn () => response()->file(resource_path('openapi.json'), [
    'Content-Type' => 'application/json',
]))->name('api.openapi');

Route::get('/v1/dividends', DividendController::class)->name('api.v1.dividends.index');

Route::get('/v1/dividends/upcoming', [DividendController::class, 'upcoming'])->name('api.v1.dividends.upcoming');
Route::get('/v1/dividends/filters', [DividendController::class, 'filters'])->name('api.v1.dividends.filters');

Route::get('/v1/dividends/matrix', [DividendController::class, 'matrix'])->name('api.v1.dividends.matrix');

Route::get('/v1/companies/{ticker}/profit', CompanyProfitController::class)
    ->where('ticker', '[A-Za-z0-9][A-Za-z0-9._-]{0,35}')->name('api.v1.companies.profit');
