<?php

use App\Http\Controllers\Api\OneRosterController;
use Illuminate\Support\Facades\Route;

Route::prefix('ims/oneroster/v1p2')
    ->middleware(['oneroster.auth'])
    ->name('oneroster.')
    ->group(function (): void {
        Route::get('orgs', [OneRosterController::class, 'orgs'])->name('orgs');
        Route::get('courses', [OneRosterController::class, 'courses'])->name('courses');
        Route::get('classes', [OneRosterController::class, 'classes'])->name('classes');
        Route::get('users', [OneRosterController::class, 'users'])->name('users');
        Route::get('enrollments', [OneRosterController::class, 'enrollments'])->name('enrollments');
    });
