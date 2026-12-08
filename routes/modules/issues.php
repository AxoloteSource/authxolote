<?php

use App\Http\Controllers\V1\Issue\IssueController;
use Illuminate\Support\Facades\Route;

Route::controller(IssueController::class)->group(function () {
    Route::get('/', 'index')
        ->middleware('isAllow:auth.issues.index');

    Route::get('{id}', 'show')
        ->middleware('isAllow:auth.issues.show');
});
