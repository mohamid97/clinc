<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Access\Http\Controllers\RoleController;
use Modules\Access\Http\Controllers\StaffController;

Route::middleware(['api', 'auth:sanctum', 'clinic.context'])
    ->prefix('api')
    ->group(function (): void {
        Route::get('clinics/{clinic}/staff', [StaffController::class, 'index'])
            ->middleware('can:staff.view');
        Route::post('clinics/{clinic}/staff', [StaffController::class, 'store'])
            ->middleware('can:staff.manage');
        Route::patch('clinics/{clinic}/staff/{member}/suspend', [StaffController::class, 'suspend'])
            ->middleware('can:staff.manage');
        Route::delete('clinics/{clinic}/staff/{member}', [StaffController::class, 'destroy'])
            ->middleware('can:staff.manage');
        Route::post('clinics/{clinic}/staff/{member}/roles/{role}', [StaffController::class, 'assignRole'])
            ->middleware('can:staff.manage');
        Route::delete('clinics/{clinic}/staff/{member}/roles/{role}', [StaffController::class, 'removeRole'])
            ->middleware('can:staff.manage');

        Route::get('clinics/{clinic}/roles', [RoleController::class, 'index'])
            ->middleware('can:roles.view');
        Route::post('clinics/{clinic}/roles', [RoleController::class, 'store'])
            ->middleware('can:roles.manage');
        Route::put('clinics/{clinic}/roles/{role}', [RoleController::class, 'update'])
            ->middleware('can:roles.manage');

        Route::get('staff', [StaffController::class, 'indexFromHeader'])
            ->middleware('can:staff.view');
        Route::get('roles', [RoleController::class, 'indexFromHeader'])
            ->middleware('can:roles.view');
    });
