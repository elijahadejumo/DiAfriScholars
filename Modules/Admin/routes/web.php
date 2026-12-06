<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\AuthController;
use Modules\Admin\Http\Controllers\DashboardController;
use Modules\Admin\Http\Controllers\ImportController;
use Modules\Admin\Http\Controllers\LeadController;
use Modules\Admin\Http\Controllers\PhotoCandidatesController;
use Modules\Admin\Http\Controllers\ScholarController;
use Modules\Admin\Http\Controllers\SuppressionController;

Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->middleware('guest')->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:6,1'])->name('admin.login');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

    Route::middleware('auth')->name('admin.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('queue', [LeadController::class, 'index'])->name('leads.index');
        Route::get('queue/{lead}', [LeadController::class, 'show'])->name('leads.show');
        Route::post('queue/{lead}/approve', [LeadController::class, 'approve'])->name('leads.approve');
        Route::post('queue/{lead}/reject', [LeadController::class, 'reject'])->name('leads.reject');
        Route::post('queue/{lead}/defer', [LeadController::class, 'defer'])->name('leads.defer');
        Route::post('queue/{lead}/recheck', [LeadController::class, 'recheck'])->name('leads.recheck');
        Route::post('queue/{lead}/remove', [LeadController::class, 'remove'])->name('leads.remove');
        Route::get('queue/{lead}/upload', [LeadController::class, 'upload'])->name('leads.upload');

        Route::get('scholars', [ScholarController::class, 'index'])->name('scholars.index');
        Route::get('scholars/{scholar:slug}/edit', [ScholarController::class, 'edit'])->name('scholars.edit');
        Route::put('scholars/{scholar:slug}', [ScholarController::class, 'update'])->name('scholars.update');
        Route::delete('scholars/{scholar:slug}', [ScholarController::class, 'destroy'])->name('scholars.destroy');

        Route::get('photo-candidates', PhotoCandidatesController::class)->middleware('throttle:30,1')->name('photos.candidates');

        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::post('import/csv', [ImportController::class, 'csv'])->name('import.csv');
        Route::post('import/run', [ImportController::class, 'run'])->name('import.run');

        Route::get('suppressions', [SuppressionController::class, 'index'])->name('suppressions.index');
        Route::post('suppressions', [SuppressionController::class, 'store'])->name('suppressions.store');
        Route::delete('suppressions/{suppression}', [SuppressionController::class, 'destroy'])->name('suppressions.destroy');
    });
});
