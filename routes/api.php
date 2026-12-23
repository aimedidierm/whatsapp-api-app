<?php

use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\SimulationController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\EnsureApiKeyIsValid;
use App\Http\Middleware\VerifyWhatsAppSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware([EnsureApiKeyIsValid::class, 'throttle:60,1'])
    ->name('api.v1.')
    ->group(function () {
        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::post('messages', [MessageController::class, 'store'])->name('messages.store');
        Route::get('messages/{message}', [MessageController::class, 'show'])->name('messages.show');

        if (! app()->isProduction()) {
            Route::post('simulate/incoming', [SimulationController::class, 'incoming'])->name('simulate.incoming');
            Route::post('simulate/messages/{message}/status', [SimulationController::class, 'status'])->name('simulate.status');
        }
    });

Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.whatsapp.verify');
Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])
    ->middleware(VerifyWhatsAppSignature::class)
    ->name('webhooks.whatsapp');
