<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Clinics\Http\Controllers\ClinicController;

Route::middleware(['api', 'auth:sanctum'])
    ->prefix('api')
    ->group(function (): void {
        Route::apiResource('clinics', ClinicController::class)
            ->only(['index', 'store', 'show', 'update']);
    });
