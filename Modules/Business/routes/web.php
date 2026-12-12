<?php

use Illuminate\Support\Facades\Route;
use Modules\Business\Http\Controllers\BranchController;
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

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/branches')
    ->name('restaurant.branches.')
    ->group(function (): void {
        Route::get('/', [BranchController::class, 'index'])->name('index');
        Route::post('/', [BranchController::class, 'store'])->name('store');
        Route::get('/{branch}', [BranchController::class, 'show'])->name('show');
        Route::patch('/{branch}', [BranchController::class, 'update'])->name('update');
        Route::patch('/{branch}/status', [BranchController::class, 'updateStatus'])->name('status.update');
        Route::patch('/{branch}/opening-hours', [BranchController::class, 'updateHours'])->name('hours.update');
        Route::patch('/{branch}/settings', [BranchController::class, 'updateSettings'])->name('settings.update');
        Route::post('/{branch}/set-main', [BranchController::class, 'setMain'])->name('set-main');
        Route::post('/{branch}/archive', [BranchController::class, 'archive'])->name('archive');
        Route::post('/{branch}/restore', [BranchController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->post('/restaurant/context/branch', [BranchController::class, 'switchContext'])
    ->name('restaurant.context.branch.update');
