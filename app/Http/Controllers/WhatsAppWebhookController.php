<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
    /**
     * Answer Meta's verification request when the webhook is registered.
     *
     * PHP turns the dots in "hub.mode" etc. into underscores.
     */
    public function verify(Request $request): Response
    {
        $verifyToken = config('services.whatsapp.verify_token');

        if (
            $request->query('hub_mode') !== 'subscribe'
            || blank($verifyToken)
            || ! hash_equals($verifyToken, (string) $request->query('hub_verify_token'))
        ) {
            return response('Verification failed.', Response::HTTP_FORBIDDEN);
        }

        return response((string) $request->query('hub_challenge'), Response::HTTP_OK, ['Content-Type' => 'text/plain']);
    }

    /**
     * Receive incoming messages and status updates.
     */
    public function handle(Request $request, WebhookProcessor $processor): Response
    {
        $processor->process($request->json()->all());

        return response('OK');
    }
}
