<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\AccountController;
use Modules\Admin\Http\Controllers\ActivityController;
use Modules\Admin\Http\Controllers\AuthController;
use Modules\Admin\Http\Controllers\DashboardController;
use Modules\Admin\Http\Controllers\ImportController;
use Modules\Admin\Http\Controllers\LeadController;
use Modules\Admin\Http\Controllers\PhotoCandidatesController;
use Modules\Admin\Http\Controllers\ScholarController;
use Modules\Admin\Http\Controllers\SetPasswordController;
use Modules\Admin\Http\Controllers\SuppressionController;
use Modules\Admin\Http\Controllers\TeamController;
use Modules\Admin\Http\Middleware\RecordAdminActivity;

Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->middleware('guest')->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:6,1'])->name('admin.login');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

    // Sign-up and new-password links that a super admin hands to an admin.
    Route::get('set-password/{token}', [SetPasswordController::class, 'edit'])->middleware('guest')->name('admin.password.edit');
    Route::post('set-password', [SetPasswordController::class, 'update'])->middleware(['guest', 'throttle:6,1'])->name('admin.password.update');

    Route::middleware(['auth', RecordAdminActivity::class])->name('admin.')->group(function () {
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
        Route::get('scholars/new', [ScholarController::class, 'create'])->name('scholars.create');
        Route::post('scholars', [ScholarController::class, 'store'])->name('scholars.store');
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

        Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('account', [AccountController::class, 'update'])->name('account.update');
        Route::put('account/password', [AccountController::class, 'password'])->name('account.password');

        Route::middleware('can:manage-admins')->group(function () {
            Route::get('team', [TeamController::class, 'index'])->name('team.index');
            Route::post('team', [TeamController::class, 'store'])->name('team.store');
            Route::put('team/{user}/role', [TeamController::class, 'role'])->name('team.role');
            Route::post('team/{user}/link', [TeamController::class, 'link'])->name('team.link');
            Route::post('team/{user}/disable', [TeamController::class, 'disable'])->name('team.disable');
            Route::post('team/{user}/enable', [TeamController::class, 'enable'])->name('team.enable');
            Route::delete('team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');

            Route::get('activity', ActivityController::class)->name('activity.index');
        });
    });
});
