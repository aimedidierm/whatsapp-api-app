<?php

namespace Tests\Feature;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WebhookPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.verify_token' => 'verify-me',
            'services.whatsapp.app_secret' => 'app-secret',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.display_phone_number' => '15550001111',
        ]);
    }

    /**
     * Post a payload to the webhook, signed the way Meta signs it.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function postSigned(array $payload, ?string $secret = 'app-secret'): TestResponse
    {
        $content = json_encode($payload);

        return $this->call('POST', '/api/webhooks/whatsapp', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $content, $secret),
        ], content: $content);
    }

    public function test_it_answers_metas_verification_challenge(): void
    {
        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=12345')
            ->assertOk()
            ->assertContent('12345');
    }

    public function test_it_rejects_a_wrong_verify_token(): void
    {
        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')
            ->assertForbidden();

        config(['services.whatsapp.verify_token' => null]);

        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=&hub.challenge=12345')
            ->assertForbidden();
    }

    public function test_it_rejects_unsigned_or_wrongly_signed_payloads(): void
    {
        $payload = WebhookPayload::incomingText('250788123456', 'Hi');

        $this->postJson('/api/webhooks/whatsapp', $payload)->assertForbidden();
        $this->postSigned($payload, 'other-secret')->assertForbidden();

        config(['services.whatsapp.app_secret' => null]);
        $this->postSigned($payload)->assertForbidden();

        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_it_stores_an_incoming_message_once(): void
    {
        $payload = WebhookPayload::incomingText('250788123456', 'Muraho!', 'Aline');

        $this->postSigned($payload)->assertOk();
        $this->postSigned($payload)->assertOk();

        $message = WhatsAppMessage::sole();
        $this->assertSame(MessageDirection::Inbound, $message->direction);
        $this->assertSame(MessageStatus::Received, $message->status);
        $this->assertSame(MessageType::Text, $message->type);
        $this->assertSame('250788123456', $message->from);
        $this->assertSame('15550001111', $message->to);
        $this->assertSame('Aline', $message->contact_name);
        $this->assertSame('Muraho!', $message->body);
    }

    public function test_it_stores_media_and_unknown_message_types(): void
    {
        $payload = WebhookPayload::incomingText('250788123456', 'x');
        data_set($payload, 'entry.0.changes.0.value.messages.0', [
            'from' => '250788123456', 'id' => 'wamid.IMG', 'timestamp' => '1766480000',
            'type' => 'image', 'image' => ['caption' => 'My receipt', 'id' => 'media-1'],
        ]);
        $this->postSigned($payload)->assertOk();

        data_set($payload, 'entry.0.changes.0.value.messages.0', [
            'from' => '250788123456', 'id' => 'wamid.NEW', 'type' => 'some_new_type',
        ]);
        $this->postSigned($payload)->assertOk();

        $image = WhatsAppMessage::where('provider_message_id', 'wamid.IMG')->sole();
        $this->assertSame(MessageType::Image, $image->type);
        $this->assertSame('My receipt', $image->body);
        $this->assertSame('media-1', $image->payload['image']['id']);

        $this->assertSame(MessageType::Unsupported, WhatsAppMessage::where('provider_message_id', 'wamid.NEW')->sole()->type);
    }

    public function test_it_ignores_payloads_for_another_phone_number(): void
    {
        $payload = WebhookPayload::incomingText('250788123456', 'Hi');
        data_set($payload, 'entry.0.changes.0.value.metadata.phone_number_id', '999');

        $this->postSigned($payload)->assertOk();

        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_it_applies_status_updates_in_order(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        $this->postSigned(WebhookPayload::status($message->provider_message_id, 'delivered', $message->to))->assertOk();
        $this->assertSame(MessageStatus::Delivered, $message->refresh()->status);
        $this->assertNotNull($message->delivered_at);

        $this->postSigned(WebhookPayload::status($message->provider_message_id, 'read', $message->to))->assertOk();
        $this->assertSame(MessageStatus::Read, $message->refresh()->status);
        $this->assertNotNull($message->read_at);
    }

    public function test_a_late_status_does_not_downgrade_the_message(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        $this->postSigned(WebhookPayload::status($message->provider_message_id, 'read', $message->to));
        $this->postSigned(WebhookPayload::status($message->provider_message_id, 'delivered', $message->to));

        $this->assertSame(MessageStatus::Read, $message->refresh()->status);
    }

    public function test_it_records_the_error_of_a_failed_status(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        $this->postSigned(WebhookPayload::status($message->provider_message_id, 'failed', $message->to, 'Message undeliverable'))->assertOk();

        $message->refresh();
        $this->assertSame(MessageStatus::Failed, $message->status);
        $this->assertStringContainsString('Message undeliverable', $message->error);
    }
}
