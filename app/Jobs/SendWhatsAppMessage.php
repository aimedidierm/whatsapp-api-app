<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 5;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60, 120];

    /**
     * Create a new job instance.
     */
    public function __construct(public WhatsAppMessage $message) {}

    /**
     * Execute the job.
     *
     * Rate limits (429) and server errors are retried; any other rejection
     * from WhatsApp (bad number, unknown template, ...) fails immediately.
     */
    public function handle(WhatsAppClient $client): void
    {
        if ($this->message->status !== MessageStatus::Queued) {
            return;
        }

        try {
            $providerMessageId = $client->send($this->message);
        } catch (WhatsAppException $exception) {
            if ($exception->isRetryable()) {
                throw $exception;
            }

            $this->message->markAsFailed($exception->getMessage());
            $this->fail($exception);

            return;
        }

        $this->message->markAsSent($providerMessageId);
    }

    /**
     * Handle a job failure after all attempts are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        if ($this->message->fresh()?->status === MessageStatus::Queued) {
            $this->message->markAsFailed($exception?->getMessage() ?? 'Sending failed.');
        }
    }
}
