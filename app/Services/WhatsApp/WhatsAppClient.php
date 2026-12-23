<?php

namespace App\Services\WhatsApp;

use App\Enums\MessageType;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppClient
{
    /**
     * Send a stored message through the WhatsApp Cloud API and return the WhatsApp message ID.
     *
     * @throws WhatsAppException
     * @throws ConnectionException
     */
    public function send(WhatsAppMessage $message): string
    {
        if (config('services.whatsapp.fake')) {
            Log::info('WHATSAPP_FAKE is on: message not sent to WhatsApp.', ['message' => $message->uuid]);

            return 'wamid.fake.'.Str::random(24);
        }

        $response = $this->request()->post(
            $this->phoneNumberId().'/messages',
            $this->payload($message),
        );

        if ($response->failed()) {
            throw WhatsAppException::fromResponse($response);
        }

        $providerMessageId = $response->json('messages.0.id');

        if (! is_string($providerMessageId)) {
            throw new WhatsAppException('WhatsApp API response did not contain a message ID.', $response);
        }

        return $providerMessageId;
    }

    /**
     * Build the Graph API payload for the message.
     *
     * @return array<string, mixed>
     */
    public function payload(WhatsAppMessage $message): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $message->to,
            'type' => $message->type->value,
        ];

        if ($message->type === MessageType::Text) {
            $payload['text'] = [
                'preview_url' => true,
                'body' => $message->body,
            ];

            return $payload;
        }

        $template = [
            'name' => $message->template['name'],
            'language' => ['code' => $message->template['language'] ?? 'en_US'],
        ];

        if (! empty($message->template['components'])) {
            $template['components'] = $message->template['components'];
        }

        $payload['template'] = $template;

        return $payload;
    }

    /**
     * Create a request authenticated against the Graph API.
     */
    protected function request(): PendingRequest
    {
        $config = config('services.whatsapp');

        if (blank($config['access_token'])) {
            throw new WhatsAppException('WHATSAPP_ACCESS_TOKEN is not configured.');
        }

        return Http::baseUrl(rtrim($config['base_url'], '/').'/'.$config['api_version'])
            ->withToken($config['access_token'])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout($config['timeout']);
    }

    /**
     * Get the configured WhatsApp business phone number ID.
     */
    protected function phoneNumberId(): string
    {
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (blank($phoneNumberId)) {
            throw new WhatsAppException('WHATSAPP_PHONE_NUMBER_ID is not configured.');
        }

        return $phoneNumberId;
    }
}
