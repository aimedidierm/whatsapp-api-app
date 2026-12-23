<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiKeyIsValid
{
    /**
     * Reject the request unless it carries the configured API key
     * in the X-API-Key header or as a bearer token.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = config('app.api_key');
        $providedKey = $request->header('X-API-Key') ?? $request->bearerToken();

        if (blank($expectedKey) || ! is_string($providedKey) || ! hash_equals($expectedKey, $providedKey)) {
            return response()->json(['message' => 'Invalid or missing API key.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
