<?php

use Illuminate\Support\Facades\Route;
use Modules\Contributions\Http\Controllers\JoinController;
use Modules\Contributions\Http\Controllers\SubmissionController;

// Public contribution form. Submissions go to the PRIVATE review queue.
Route::get('/contribute/submit', [SubmissionController::class, 'create'])->name('contribute.form');
Route::post('/contribute/submit', [SubmissionController::class, 'store'])
    ->middleware('throttle:contributions')
    ->name('contribute.store');
Route::get('/contribute/thanks', [SubmissionController::class, 'thanks'])->name('contribute.thanks');
Route::get('/contribute/lookup', [SubmissionController::class, 'lookup'])
    ->middleware('throttle:60,1')
    ->name('contribute.lookup');

// Researchers adding themselves: sign in, confirm the ties we found, submit for review.
Route::get('/join', [JoinController::class, 'start'])->name('join.start');
Route::get('/join/linkedin', [JoinController::class, 'redirect'])->middleware('throttle:20,1')->name('join.linkedin');
// Registered with LinkedIn as the app's redirect URL.
Route::get('/join/linkedin/callback', [JoinController::class, 'callback'])->middleware('throttle:20,1')->name('join.linkedin.callback');
Route::get('/join/me', [JoinController::class, 'show'])->middleware('throttle:30,1')->name('join.me');
Route::post('/join/me', [JoinController::class, 'store'])->middleware('throttle:contributions')->name('join.store');
Route::post('/join/sign-out', [JoinController::class, 'signOut'])->name('join.sign-out');
Route::get('/join/institutions', [JoinController::class, 'institutions'])->middleware('throttle:60,1')->name('join.institutions');
