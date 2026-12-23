<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MessageDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\WhatsAppMessageResource;
use App\Jobs\SendWhatsAppMessage;
use App\Models\WhatsAppMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MessageController extends Controller
{
    /**
     * List messages, newest first, optionally filtered by phone number and direction.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'direction' => ['nullable', Rule::enum(MessageDirection::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $messages = WhatsAppMessage::query()
            ->when($validated['phone'] ?? null, fn ($query, string $phone) => $query->withPhone(ltrim($phone, '+')))
            ->when($validated['direction'] ?? null, fn ($query, string $direction) => $query->where('direction', $direction))
            ->latest('id')
            ->paginate($validated['per_page'] ?? 50)
            ->withQueryString();

        return WhatsAppMessageResource::collection($messages);
    }

    /**
     * Store the message and queue it for sending.
     */
    public function store(SendMessageRequest $request): JsonResponse
    {
        $message = WhatsAppMessage::create($request->validated());

        SendWhatsAppMessage::dispatch($message);

        return WhatsAppMessageResource::make($message->refresh())
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    /**
     * Show a message and its delivery status.
     */
    public function show(WhatsAppMessage $message): WhatsAppMessageResource
    {
        return WhatsAppMessageResource::make($message);
    }
}
