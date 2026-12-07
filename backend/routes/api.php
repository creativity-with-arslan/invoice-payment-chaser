<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->name('auth.register');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('auth.login');
    });

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('auth.logout');

        Route::post('/workspaces', [WorkspaceController::class, 'store'])
            ->name('workspaces.store');

        // Workspace invitations
        Route::post('/invitations', [InvitationController::class, 'store'])
            ->name('invitations.store');

        Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])
            ->middleware('throttle:10,1')
            ->name('invitations.accept');

        // Routes requiring an active workspace
       // Routes requiring an active workspace
Route::middleware('workspace')->group(function () {

    Route::get('/me', [AuthController::class, 'me'])
        ->name('auth.me');

    Route::get('/invitations', [InvitationController::class, 'index'])
        ->name('invitations.index');

    Route::apiResource('clients', ClientController::class);

    Route::delete('/workspaces/{workspace}', [WorkspaceController::class, 'destroy'])
    ->name('workspaces.destroy');

});

    });
});
