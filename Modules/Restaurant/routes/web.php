<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\RestaurantDashboardController;

Route::middleware(['web', 'auth'])
    ->prefix('restaurant')
    ->name('restaurant.')
    ->group(function (): void {
        Route::get('/', [RestaurantDashboardController::class, 'index'])->name('dashboard');
    });
