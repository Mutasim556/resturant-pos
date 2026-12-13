<?php

use Illuminate\Support\Facades\Route;
use Modules\Business\Http\Controllers\AuditController;
use Modules\Business\Http\Controllers\BillingCounterController;
use Modules\Business\Http\Controllers\BranchAssignmentController;
use Modules\Business\Http\Controllers\BranchController;
use Modules\Business\Http\Controllers\BusinessProfileController;
use Modules\Business\Http\Controllers\DeviceController;
use Modules\Business\Http\Controllers\DevicePairingController;
use Modules\Business\Http\Controllers\RestaurantSettingsController;
use Modules\Business\Http\Controllers\EmployeeController;
use Modules\Business\Http\Controllers\RoleController;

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

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/employees')
    ->name('restaurant.employees.')
    ->group(function (): void {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
        Route::post('/', [EmployeeController::class, 'store'])->name('store');
        Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show');
        Route::patch('/{employee}', [EmployeeController::class, 'update'])->name('update');
        Route::patch('/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('status.update');
        Route::patch('/{employee}/account/status', [EmployeeController::class, 'toggleAccountStatus'])->name('account.status.update');
        Route::get('/{employee}/photo', [EmployeeController::class, 'showPhoto'])->name('photo.show');
        Route::post('/{employee}/photo', [EmployeeController::class, 'storePhoto'])->name('photo.store');
        Route::delete('/{employee}/photo', [EmployeeController::class, 'destroyPhoto'])->name('photo.destroy');
        Route::post('/{employee}/archive', [EmployeeController::class, 'archive'])->name('archive');
        Route::post('/{employee}/restore', [EmployeeController::class, 'restore'])->name('restore');
        Route::patch('/{employee}/roles', [RoleController::class, 'assignEmployeeRoles'])->name('roles.assign');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/roles')
    ->name('restaurant.roles.')
    ->group(function (): void {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}', [RoleController::class, 'show'])->name('show');
        Route::patch('/{role}', [RoleController::class, 'update'])->name('update');
        Route::post('/{role}/clone', [RoleController::class, 'clone'])->name('clone');
        Route::patch('/{role}/status', [RoleController::class, 'updateStatus'])->name('status.update');
        Route::post('/{role}/archive', [RoleController::class, 'archive'])->name('archive');
        Route::post('/{role}/restore', [RoleController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/branch-assignments')
    ->name('restaurant.branch-assignments.')
    ->group(function (): void {
        Route::get('/', [BranchAssignmentController::class, 'index'])->name('index');
        Route::post('/', [BranchAssignmentController::class, 'store'])->name('store');
        Route::post('/employees/{employee}/transfer', [BranchAssignmentController::class, 'transfer'])->name('transfer');
        Route::post('/{assignment}/revoke', [BranchAssignmentController::class, 'revoke'])->name('revoke');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/counters')
    ->name('restaurant.counters.')
    ->group(function (): void {
        Route::get('/', [BillingCounterController::class, 'index'])->name('index');
        Route::post('/', [BillingCounterController::class, 'store'])->name('store');
        Route::get('/{counter}', [BillingCounterController::class, 'show'])->name('show');
        Route::patch('/{counter}', [BillingCounterController::class, 'update'])->name('update');
        Route::patch('/{counter}/status', [BillingCounterController::class, 'updateStatus'])->name('status.update');
        Route::post('/{counter}/set-default', [BillingCounterController::class, 'setDefault'])->name('set-default');
        Route::post('/{counter}/archive', [BillingCounterController::class, 'archive'])->name('archive');
        Route::post('/{counter}/restore', [BillingCounterController::class, 'restore'])->name('restore');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/devices')
    ->name('restaurant.devices.')
    ->group(function (): void {
        Route::get('/', [DeviceController::class, 'index'])->name('index');
        Route::post('/', [DeviceController::class, 'store'])->name('store');
        Route::get('/{device}', [DeviceController::class, 'show'])->name('show');
        Route::post('/{device}/approve', [DeviceController::class, 'approve'])->name('approve');
        Route::post('/{device}/reject', [DeviceController::class, 'reject'])->name('reject');
        Route::post('/{device}/suspend', [DeviceController::class, 'suspend'])->name('suspend');
        Route::post('/{device}/restore-access', [DeviceController::class, 'restoreAccess'])->name('restore-access');
        Route::post('/{device}/revoke', [DeviceController::class, 'revoke'])->name('revoke');
        Route::post('/{device}/archive', [DeviceController::class, 'archive'])->name('archive');
    });

Route::middleware(['web'])
    ->prefix('device')
    ->name('device.')
    ->group(function (): void {
        Route::get('/register', [DevicePairingController::class, 'show'])->name('register');
        Route::post('/pair', [DevicePairingController::class, 'pair'])->middleware('throttle:10,1')->name('pair');
        Route::post('/complete-registration', [DevicePairingController::class, 'complete'])->name('complete');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/settings')
    ->name('restaurant.settings.')
    ->group(function (): void {
        Route::get('/', [RestaurantSettingsController::class, 'index'])->name('index');
        Route::patch('/', [RestaurantSettingsController::class, 'update'])->name('update');
        Route::post('/reset', [RestaurantSettingsController::class, 'reset'])->name('reset');
    });

Route::middleware(['web', 'auth'])
    ->prefix('restaurant/audit-logs')
    ->name('restaurant.audit-logs.')
    ->group(function (): void {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/export', [AuditController::class, 'export'])->name('export');
    });
