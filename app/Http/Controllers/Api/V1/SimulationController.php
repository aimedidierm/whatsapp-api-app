<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MessageDirection;
use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsAppMessageResource;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WebhookPayload;
use App\Services\WhatsApp\WebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Feeds fake webhook payloads through the real webhook processor.
 * These routes are not registered in production.
 */
class SimulationController extends Controller
{
    public function __construct(protected WebhookProcessor $processor) {}

    /**
     * Simulate a WhatsApp user sending a text message to the business number.
     */
    public function incoming(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'string', 'regex:/^[1-9]\d{7,14}$/'],
            'body' => ['required', 'string', 'max:4096'],
            'contact_name' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = WebhookPayload::incomingText($validated['from'], $validated['body'], $validated['contact_name'] ?? null);

        $this->processor->process($payload);

        $message = WhatsAppMessage::query()
            ->where('provider_message_id', data_get($payload, 'entry.0.changes.0.value.messages.0.id'))
            ->firstOrFail();

        return WhatsAppMessageResource::make($message)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Simulate WhatsApp reporting a new status for an outbound message.
     */
    public function status(Request $request, WhatsAppMessage $message): WhatsAppMessageResource
    {
        $validated = $request->validate([
            'status' => ['required', 'in:sent,delivered,read,failed'],
            'error' => ['nullable', 'string', 'max:500'],
        ]);

        if ($message->direction !== MessageDirection::Outbound || blank($message->provider_message_id)) {
            throw ValidationException::withMessages([
                'status' => 'Only outbound messages that WhatsApp accepted (status "sent" or later) can get status updates.',
            ]);
        }

        $this->processor->process(WebhookPayload::status(
            $message->provider_message_id,
            $validated['status'],
            $message->to,
            $validated['status'] === 'failed' ? ($validated['error'] ?? 'Simulated failure') : null,
        ));

        return WhatsAppMessageResource::make($message->refresh());
    }
}
