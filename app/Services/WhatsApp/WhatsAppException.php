<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\Response;
use RuntimeException;

class WhatsAppException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?Response $response = null,
    ) {
        parent::__construct($message, $response?->status() ?? 0);
    }

    /**
     * Build an exception from an error response of the Graph API.
     */
    public static function fromResponse(Response $response): self
    {
        $error = $response->json('error.message') ?? $response->body();

        return new self("WhatsApp API error ({$response->status()}): {$error}", $response);
    }

    /**
     * Determine if sending again later could succeed (rate limit or server error).
     */
    public function isRetryable(): bool
    {
        if ($this->response === null) {
            return false;
        }

        return $this->response->status() === 429 || $this->response->serverError();
    }
}
