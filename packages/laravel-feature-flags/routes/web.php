<?php

use Illuminate\Support\Facades\Route;
use Mostafawebdev\FeatureFlags\Http\Controllers\FlagController;

Route::middleware(config('feature-flags.middleware', ['web']))
    ->prefix(config('feature-flags.path', 'features'))
    ->name('feature-flags.')
    ->group(function () {
        Route::get('/', [FlagController::class, 'index'])->name('index');
        Route::post('/', [FlagController::class, 'store'])->name('store');
        Route::get('/{flag:key}', [FlagController::class, 'show'])->name('show');
        Route::post('/{flag:key}', [FlagController::class, 'update'])->name('update');
        Route::post('/{flag:key}/toggle', [FlagController::class, 'toggle'])->name('toggle');
        Route::post('/{flag:key}/targets', [FlagController::class, 'storeTarget'])->name('targets.store');
        Route::delete('/{flag:key}/targets/{target}', [FlagController::class, 'destroyTarget'])->name('targets.destroy');
        Route::post('/{flag:key}/evaluate', [FlagController::class, 'evaluate'])->name('evaluate');
    });
