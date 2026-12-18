<?php
use App\Http\Controllers\Api\V1\ResendWebhookController;
use App\Http\Controllers\Api\V1\PublicInvoiceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\InvoiceController;
Route::prefix('v1')->group(function () {
// Resend email event webhook
Route::post('/webhooks/resend', [ResendWebhookController::class, 'handle'])
    ->name('webhooks.resend');
// Public invoice viewing
Route::get('/public/invoices/{token}', [PublicInvoiceController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('public.invoices.show');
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

Route::get(
    '/invoices/{invoice}/pdf',
    [InvoiceController::class, 'pdf']
)->name('invoices.pdf');

Route::post(
    '/invoices/{invoice}/send',
    [InvoiceController::class, 'send']
)->name('invoices.send');

Route::apiResource('invoices', InvoiceController::class);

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
