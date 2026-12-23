<?php

namespace App\Models;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Carbon\CarbonInterface;
use Database\Factories\WhatsAppMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Table('whatsapp_messages')]
#[RouteKey('uuid')]
#[Fillable([
    'direction', 'from', 'to', 'contact_name', 'type', 'body', 'template', 'payload', 'status',
    'provider_message_id', 'error', 'sent_at', 'delivered_at', 'read_at',
])]
class WhatsAppMessage extends Model
{
    /** @use HasFactory<WhatsAppMessageFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'direction' => 'outbound',
        'status' => 'queued',
    ];

    /**
     * Assign a public UUID when the message is created.
     */
    protected static function booted(): void
    {
        static::creating(function (WhatsAppMessage $message): void {
            $message->uuid ??= (string) Str::uuid7();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => MessageDirection::class,
            'type' => MessageType::class,
            'status' => MessageStatus::class,
            'template' => 'array',
            'payload' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    /**
     * Limit the query to messages sent to or received from a phone number.
     *
     * @param  Builder<WhatsAppMessage>  $query
     */
    #[Scope]
    protected function withPhone(Builder $query, string $phone): void
    {
        $query->where(fn (Builder $query) => $query->where('to', $phone)->orWhere('from', $phone));
    }

    /**
     * Mark the message as accepted by WhatsApp.
     */
    public function markAsSent(string $providerMessageId): void
    {
        $this->update([
            'status' => MessageStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'error' => null,
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark the message as permanently failed.
     */
    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => MessageStatus::Failed,
            'error' => $error,
        ]);
    }

    /**
     * Apply a status reported by the WhatsApp webhook.
     *
     * Updates arrive out of order, so a status never replaces a later one
     * (for example "delivered" arriving after "read" is ignored).
     */
    public function applyWebhookStatus(MessageStatus $status, CarbonInterface $occurredAt, ?string $error = null): void
    {
        $attributes = match ($status) {
            MessageStatus::Sent => ['sent_at' => $this->sent_at ?? $occurredAt],
            MessageStatus::Delivered => ['delivered_at' => $this->delivered_at ?? $occurredAt],
            MessageStatus::Read => ['read_at' => $this->read_at ?? $occurredAt, 'delivered_at' => $this->delivered_at ?? $occurredAt],
            MessageStatus::Failed => ['error' => $error ?? 'WhatsApp reported the message as failed.'],
            default => [],
        };

        if ($status->rank() > $this->status->rank()) {
            $attributes['status'] = $status;
        }

        $this->update($attributes);
    }
}
