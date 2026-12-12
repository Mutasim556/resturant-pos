<?php

use Illuminate\Support\Facades\Route;
use Modules\Business\Http\Controllers\BusinessProfileController;

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/settings/business')
    ->name('restaurant.settings.business.')
    ->group(function (): void {
        Route::get('/', [BusinessProfileController::class, 'show'])->name('show');
        Route::patch('/', [BusinessProfileController::class, 'update'])->name('update');
        Route::post('/logo', [BusinessProfileController::class, 'storeLogo'])->name('logo.store');
        Route::delete('/logo', [BusinessProfileController::class, 'destroyLogo'])->name('logo.destroy');
    });
