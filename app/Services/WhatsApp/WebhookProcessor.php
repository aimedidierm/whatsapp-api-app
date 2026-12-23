<?php

namespace App\Services\WhatsApp;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class WebhookProcessor
{
    /**
     * Store incoming messages and apply status updates from a webhook payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function process(array $payload): void
    {
        if (($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return;
        }

        foreach (Arr::wrap($payload['entry'] ?? []) as $entry) {
            foreach (Arr::wrap($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? null) !== 'messages' || ! is_array($change['value'] ?? null)) {
                    continue;
                }

                $this->processValue($change['value']);
            }
        }
    }

    /**
     * Process the "value" object of a "messages" change.
     *
     * @param  array<string, mixed>  $value
     */
    protected function processValue(array $value): void
    {
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (filled($phoneNumberId) && data_get($value, 'metadata.phone_number_id') !== $phoneNumberId) {
            Log::warning('Ignored WhatsApp webhook for another phone number.', [
                'phone_number_id' => data_get($value, 'metadata.phone_number_id'),
            ]);

            return;
        }

        $businessNumber = (string) data_get($value, 'metadata.display_phone_number', '');
        $contactNames = collect($value['contacts'] ?? [])
            ->mapWithKeys(fn (array $contact) => [$contact['wa_id'] ?? '' => data_get($contact, 'profile.name')]);

        foreach (Arr::wrap($value['messages'] ?? []) as $message) {
            $this->storeIncomingMessage($message, $businessNumber, $contactNames->get($message['from'] ?? ''));
        }

        foreach (Arr::wrap($value['statuses'] ?? []) as $status) {
            $this->applyStatus($status);
        }
    }

    /**
     * Store an incoming message once, even if WhatsApp delivers the webhook again.
     *
     * @param  array<string, mixed>  $message
     */
    protected function storeIncomingMessage(array $message, string $businessNumber, ?string $contactName): void
    {
        if (blank($message['id'] ?? null) || blank($message['from'] ?? null)) {
            return;
        }

        $type = MessageType::tryFrom($message['type'] ?? '') ?? MessageType::Unsupported;

        WhatsAppMessage::firstOrCreate(
            ['provider_message_id' => $message['id']],
            [
                'direction' => MessageDirection::Inbound,
                'from' => $message['from'],
                'to' => $businessNumber,
                'contact_name' => $contactName,
                'type' => $type,
                'body' => $this->extractBody($type, $message),
                'payload' => $message,
                'status' => MessageStatus::Received,
                'sent_at' => $this->timestamp($message),
            ],
        );
    }

    /**
     * Apply a delivery status to the outbound message it refers to.
     *
     * @param  array<string, mixed>  $status
     */
    protected function applyStatus(array $status): void
    {
        $newStatus = MessageStatus::tryFrom($status['status'] ?? '');

        if (! in_array($newStatus, [MessageStatus::Sent, MessageStatus::Delivered, MessageStatus::Read, MessageStatus::Failed], true)) {
            return;
        }

        $message = WhatsAppMessage::query()
            ->where('direction', MessageDirection::Outbound)
            ->where('provider_message_id', $status['id'] ?? null)
            ->first();

        if ($message === null) {
            return;
        }

        $error = collect($status['errors'] ?? [])
            ->map(fn (array $error) => trim(($error['code'] ?? '').' '.($error['title'] ?? '').': '.(data_get($error, 'error_data.details') ?? $error['message'] ?? '')))
            ->implode('; ');

        $message->applyWebhookStatus($newStatus, $this->timestamp($status), $error ?: null);
    }

    /**
     * Get a readable body for the message, whatever its type.
     *
     * @param  array<string, mixed>  $message
     */
    protected function extractBody(MessageType $type, array $message): ?string
    {
        return match ($type) {
            MessageType::Text => data_get($message, 'text.body'),
            MessageType::Image, MessageType::Video, MessageType::Document => data_get($message, "{$type->value}.caption")
                ?? data_get($message, "{$type->value}.filename")
                ?? "[{$type->value}]",
            MessageType::Button => data_get($message, 'button.text'),
            MessageType::Interactive => data_get($message, 'interactive.button_reply.title')
                ?? data_get($message, 'interactive.list_reply.title'),
            MessageType::Reaction => data_get($message, 'reaction.emoji'),
            MessageType::Location => trim(data_get($message, 'location.name', '').' ('.data_get($message, 'location.latitude').', '.data_get($message, 'location.longitude').')'),
            default => "[{$type->value}]",
        };
    }

    /**
     * Get the time of an event from its Unix "timestamp" field.
     *
     * @param  array<string, mixed>  $event
     */
    protected function timestamp(array $event): Carbon
    {
        return is_numeric($event['timestamp'] ?? null)
            ? Carbon::createFromTimestamp((int) $event['timestamp'])
            : now();
    }
}
