<?php

use Illuminate\Support\Facades\Route;
use Modules\Business\Http\Controllers\Api\SyncTransportController;
use Modules\Business\Http\Middleware\AuthenticateSyncNode;

Route::prefix('api/sync/v1')
    ->middleware([AuthenticateSyncNode::class])
    ->group(function (): void {
        Route::get('/capabilities', [SyncTransportController::class, 'capabilities'])->name('api.sync.v1.capabilities');
        Route::post('/push', [SyncTransportController::class, 'push'])->name('api.sync.v1.push');
        Route::post('/pull', [SyncTransportController::class, 'pull'])->name('api.sync.v1.pull');
        Route::post('/acknowledge', [SyncTransportController::class, 'acknowledge'])->name('api.sync.v1.acknowledge');
    });
