<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\DataController;
use Modules\Catalog\Http\Controllers\DirectoryController;
use Modules\Catalog\Http\Controllers\HomeController;
use Modules\Catalog\Http\Controllers\ProfileController;

Route::get('/', HomeController::class)->name('home');

Route::get('/scholars', [DirectoryController::class, 'index'])->name('scholars.index');
Route::get('/scholars/{scholar}', ProfileController::class)->name('scholars.show');

// Country pages list scholars by African tie, e.g. /country/ng. Field pages use a slug.
Route::get('/country/{code}', [DirectoryController::class, 'country'])
    ->where('code', '[A-Za-z]{2}')
    ->name('country.show');
Route::get('/discipline/{slug}', [DirectoryController::class, 'discipline'])->name('discipline.show');
Route::get('/field/{slug}', [DirectoryController::class, 'field'])->name('field.show');

Route::get('/countries', [DirectoryController::class, 'countries'])->name('countries.index');
Route::get('/fields', [DirectoryController::class, 'fields'])->name('fields.index');

// Open data downloads, CC BY 4.0.
Route::get('/data', [DataController::class, 'index'])->name('data.index');
Route::get('/data/scholars.json', [DataController::class, 'json'])->name('data.json');
Route::get('/data/scholars.csv', [DataController::class, 'csv'])->name('data.csv');

Route::view('/about', 'catalog::pages.about')->name('about');
Route::view('/privacy', 'catalog::pages.privacy')->name('privacy');
Route::view('/contribute', 'catalog::pages.contribute')->name('contribute');
