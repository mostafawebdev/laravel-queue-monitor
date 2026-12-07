<?php

use Illuminate\Support\Facades\Route;
use Mostafawebdev\QueueMonitor\Http\Controllers\FailureController;

Route::middleware(config('queue-monitor.middleware', ['web']))
    ->prefix(config('queue-monitor.path', 'queue-monitor'))
    ->name('queue-monitor.')
    ->group(function () {
        Route::get('/', [FailureController::class, 'index'])->name('index');
        Route::post('/prune', [FailureController::class, 'prune'])->name('prune');
        Route::post('/retry-all', [FailureController::class, 'retryAll'])->name('retry-all');
        Route::get('/{failure}', [FailureController::class, 'show'])->name('show');
        Route::post('/{failure}/retry', [FailureController::class, 'retry'])->name('retry');
        Route::post('/{failure}/resolve', [FailureController::class, 'resolve'])->name('resolve');
    });
