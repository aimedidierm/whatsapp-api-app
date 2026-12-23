<?php

namespace App\Enums;

enum MessageStatus: string
{
    /**
     * Accepted by the API and waiting for the queue worker.
     */
    case Queued = 'queued';

    /**
     * Accepted by the WhatsApp Cloud API.
     */
    case Sent = 'sent';

    /**
     * Delivered to the recipient's phone (reported by the webhook).
     */
    case Delivered = 'delivered';

    /**
     * Read by the recipient (reported by the webhook).
     */
    case Read = 'read';

    /**
     * Rejected by WhatsApp or failed after all retries.
     */
    case Failed = 'failed';

    /**
     * An inbound message received from a WhatsApp user.
     */
    case Received = 'received';

    /**
     * Get the position of the status in the outbound lifecycle.
     *
     * Webhook status updates can arrive out of order, so a status only
     * replaces another one with a lower rank.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Queued => 0,
            self::Sent => 1,
            self::Delivered => 2,
            self::Read => 3,
            self::Failed => 4,
            self::Received => 5,
        };
    }
}
