<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Middleware\RecordAdminActivity;
use Modules\Connect\Http\Controllers\AdminController;
use Modules\Connect\Http\Controllers\ConnectController;
use Modules\Connect\Http\Controllers\DashboardController;
use Modules\Connect\Http\Controllers\SignInController;
use Modules\Connect\Http\Middleware\RequireOrcidSession;

// Public: who is open to what.
Route::get('/connect', [ConnectController::class, 'index'])->name('connect.index');

// Researchers: sign in with ORCID, then manage their own entry.
Route::get('/connect/start', [SignInController::class, 'start'])->name('connect.start');
Route::get('/connect/sign-in', [SignInController::class, 'redirect'])->middleware('throttle:20,1')->name('connect.sign-in');
// Registered with ORCID as the app's redirect URI.
Route::get('/contribute/orcid/callback', [SignInController::class, 'callback'])->middleware('throttle:20,1')->name('connect.orcid.callback');
Route::post('/connect/sign-out', [SignInController::class, 'signOut'])->name('connect.sign-out');

Route::middleware(RequireOrcidSession::class)->prefix('connect/me')->group(function () {
    Route::get('/', [DashboardController::class, 'show'])->name('connect.me');
    Route::put('/', [DashboardController::class, 'update'])->name('connect.me.update');
    Route::post('/pause', [DashboardController::class, 'pause'])->name('connect.me.pause');
    Route::post('/renew', [DashboardController::class, 'renew'])->name('connect.me.renew');
    Route::delete('/', [DashboardController::class, 'destroy'])->name('connect.me.destroy');
});

// Maintainers: hide on misuse only.
Route::middleware(['auth', RecordAdminActivity::class])->prefix('admin/connect')->name('admin.connect.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/{profile}/hide', [AdminController::class, 'hide'])->name('hide');
    Route::post('/{profile}/unhide', [AdminController::class, 'unhide'])->name('unhide');
});
