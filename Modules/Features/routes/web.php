<?php

use Illuminate\Support\Facades\Route;
use Modules\Features\Http\Controllers\FeaturedController;

// Scholar of the Month: current and past features.
Route::get('/featured', [FeaturedController::class, 'index'])->name('featured.index');
Route::get('/featured/{month}', [FeaturedController::class, 'show'])
    ->where('month', '\d{4}-\d{2}')
    ->name('featured.show');
