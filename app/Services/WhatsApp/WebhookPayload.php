<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Str;

/**
 * Builds webhook payloads in the format the WhatsApp Cloud API sends.
 *
 * Used to simulate incoming messages and status updates during testing.
 */
class WebhookPayload
{
    /**
     * Build the payload for an incoming text message.
     *
     * @return array<string, mixed>
     */
    public static function incomingText(string $from, string $body, ?string $contactName = null): array
    {
        return self::wrap([
            'contacts' => [['profile' => ['name' => $contactName ?? $from], 'wa_id' => $from]],
            'messages' => [[
                'from' => $from,
                'id' => 'wamid.simulated.'.Str::random(24),
                'timestamp' => (string) now()->getTimestamp(),
                'type' => 'text',
                'text' => ['body' => $body],
            ]],
        ]);
    }

    /**
     * Build the payload for a status update of an outbound message.
     *
     * @return array<string, mixed>
     */
    public static function status(string $providerMessageId, string $status, string $recipient, ?string $error = null): array
    {
        $update = [
            'id' => $providerMessageId,
            'status' => $status,
            'timestamp' => (string) now()->getTimestamp(),
            'recipient_id' => $recipient,
        ];

        if ($error !== null) {
            $update['errors'] = [['code' => 131000, 'title' => 'Something went wrong', 'error_data' => ['details' => $error]]];
        }

        return self::wrap(['statuses' => [$update]]);
    }

    /**
     * Wrap a "value" object in the webhook envelope.
     *
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    protected static function wrap(array $value): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'simulated',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => (string) config('services.whatsapp.display_phone_number', ''),
                            'phone_number_id' => (string) config('services.whatsapp.phone_number_id', ''),
                        ],
                        ...$value,
                    ],
                ]],
            ]],
        ];
    }
}
