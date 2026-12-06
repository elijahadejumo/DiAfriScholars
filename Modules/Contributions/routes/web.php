<?php

use Illuminate\Support\Facades\Route;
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
