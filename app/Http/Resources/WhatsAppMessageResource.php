<?php

namespace App\Http\Resources;

use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WhatsAppMessage
 */
class WhatsAppMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'direction' => $this->direction,
            'from' => $this->from,
            'to' => $this->to,
            'contact_name' => $this->contact_name,
            'type' => $this->type,
            'body' => $this->body,
            'template' => $this->template,
            'status' => $this->status,
            'whatsapp_message_id' => $this->provider_message_id,
            'error' => $this->error,
            'sent_at' => $this->sent_at,
            'delivered_at' => $this->delivered_at,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
        ];
    }
}
