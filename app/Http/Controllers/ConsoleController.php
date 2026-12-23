<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ConsoleController extends Controller
{
    /**
     * Show the browser console for testing the API and the webhook.
     *
     * The page itself holds no data: it calls the API with the key the user types in.
     */
    public function __invoke(): View
    {
        $whatsapp = config('services.whatsapp');

        return view('console', [
            'checks' => [
                'API_KEY' => filled(config('app.api_key')),
                'WHATSAPP_ACCESS_TOKEN' => filled($whatsapp['access_token']),
                'WHATSAPP_PHONE_NUMBER_ID' => filled($whatsapp['phone_number_id']),
                'WHATSAPP_VERIFY_TOKEN' => filled($whatsapp['verify_token']),
                'WHATSAPP_APP_SECRET' => filled($whatsapp['app_secret']),
            ],
            'isFake' => (bool) $whatsapp['fake'],
            'canSimulate' => ! app()->isProduction(),
            'webhookUrl' => route('webhooks.whatsapp'),
        ]);
    }
}
