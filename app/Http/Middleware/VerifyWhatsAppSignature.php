<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyWhatsAppSignature
{
    /**
     * Reject webhook calls that are not signed by Meta with the app secret.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appSecret = config('services.whatsapp.app_secret');

        if (blank($appSecret)) {
            Log::error('WhatsApp webhook rejected: WHATSAPP_APP_SECRET is not configured.');

            return response('Webhook signature cannot be verified.', Response::HTTP_FORBIDDEN);
        }

        $signature = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);

        if (! hash_equals($expected, $signature)) {
            return response('Invalid signature.', Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
