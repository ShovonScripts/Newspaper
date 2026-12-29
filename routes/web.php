<?php

use App\Http\Controllers\Public\ImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Static-Cached Image Optimization & OG Banner Routes
|--------------------------------------------------------------------------
| Must remain registered before any wildcard /{category} routes.
*/
Route::get('/img/resize/{preset}/{path}', [ImageController::class, 'resize'])
    ->where('preset', '[a-z_]+')
    ->where('path', '.*')
    ->name('img.resize');

Route::get('/img/og-banner/{article}', [ImageController::class, 'ogBanner'])
    ->whereNumber('article')
    ->name('img.og-banner');
