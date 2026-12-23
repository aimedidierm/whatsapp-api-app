<?php

namespace App\Enums;

enum MessageDirection: string
{
    /**
     * Sent from this app to a WhatsApp user.
     */
    case Outbound = 'outbound';

    /**
     * Received from a WhatsApp user through the webhook.
     */
    case Inbound = 'inbound';
}
