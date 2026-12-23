<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Jobs\SendWhatsAppMessage;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendWhatsAppMessageJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.access_token' => 'meta-token',
            'services.whatsapp.phone_number_id' => '123456789',
        ]);

        Http::preventStrayRequests();
    }

    public function test_it_marks_the_message_as_sent(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.XYZ']]])]);

        $message = WhatsAppMessage::factory()->create();

        SendWhatsAppMessage::dispatchSync($message);

        $message->refresh();
        $this->assertSame(MessageStatus::Sent, $message->status);
        $this->assertSame('wamid.XYZ', $message->provider_message_id);
        $this->assertNotNull($message->sent_at);
    }

    public function test_it_marks_the_message_as_failed_when_whatsapp_rejects_it(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Template name does not exist']], 404)]);

        $message = WhatsAppMessage::factory()->template()->create();

        SendWhatsAppMessage::dispatchSync($message);

        $message->refresh();
        $this->assertSame(MessageStatus::Failed, $message->status);
        $this->assertStringContainsString('Template name does not exist', $message->error);
    }

    public function test_it_rethrows_rate_limit_errors_so_the_queue_retries(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Rate limit hit']], 429)]);

        $message = WhatsAppMessage::factory()->create();

        try {
            (new SendWhatsAppMessage($message))->handle(app(WhatsAppClient::class));
            $this->fail('Expected a retryable exception.');
        } catch (WhatsAppException $exception) {
            $this->assertTrue($exception->isRetryable());
        }

        $this->assertSame(MessageStatus::Queued, $message->refresh()->status);
    }

    public function test_it_does_not_resend_a_message_that_was_already_sent(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        SendWhatsAppMessage::dispatchSync($message);

        Http::assertNothingSent();
    }
}
