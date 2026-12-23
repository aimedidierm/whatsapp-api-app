<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Jobs\SendWhatsAppMessage;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendMessageApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.api_key' => 'test-key']);
        Queue::fake();
    }

    public function test_it_rejects_requests_without_a_valid_api_key(): void
    {
        $this->postJson('/api/v1/messages', ['to' => '250788123456', 'body' => 'Hi'])
            ->assertUnauthorized();

        $this->postJson('/api/v1/messages', ['to' => '250788123456', 'body' => 'Hi'], ['X-API-Key' => 'wrong'])
            ->assertUnauthorized();

        Queue::assertNothingPushed();
    }

    public function test_it_rejects_every_request_when_no_api_key_is_configured(): void
    {
        config(['app.api_key' => null]);

        $this->postJson('/api/v1/messages', ['to' => '250788123456', 'body' => 'Hi'], ['X-API-Key' => ''])
            ->assertUnauthorized();
    }

    public function test_it_queues_a_text_message(): void
    {
        $response = $this->postJson('/api/v1/messages', [
            'to' => '+250 788-123-456',
            'body' => 'Hello from Laravel',
        ], ['X-API-Key' => 'test-key']);

        $response->assertAccepted()
            ->assertJsonPath('data.to', '250788123456')
            ->assertJsonPath('data.type', 'text')
            ->assertJsonPath('data.status', 'queued');

        $message = WhatsAppMessage::sole();
        $this->assertSame($message->uuid, $response->json('data.id'));
        $this->assertSame(MessageType::Text, $message->type);

        Queue::assertPushed(SendWhatsAppMessage::class, fn (SendWhatsAppMessage $job) => $job->message->is($message));
    }

    public function test_it_accepts_the_api_key_as_a_bearer_token(): void
    {
        $this->withToken('test-key')
            ->postJson('/api/v1/messages', ['to' => '250788123456', 'body' => 'Hi'])
            ->assertAccepted();
    }

    public function test_it_queues_a_template_message(): void
    {
        $this->postJson('/api/v1/messages', [
            'to' => '250788123456',
            'type' => 'template',
            'template' => ['name' => 'hello_world', 'language' => 'en_US'],
        ], ['X-API-Key' => 'test-key'])
            ->assertAccepted()
            ->assertJsonPath('data.type', 'template')
            ->assertJsonPath('data.template.name', 'hello_world');

        Queue::assertPushed(SendWhatsAppMessage::class);
    }

    public function test_it_validates_the_payload(): void
    {
        $this->postJson('/api/v1/messages', ['to' => '0788', 'type' => 'video'], ['X-API-Key' => 'test-key'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to', 'type']);

        $this->postJson('/api/v1/messages', ['to' => '250788123456'], ['X-API-Key' => 'test-key'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->postJson('/api/v1/messages', ['to' => '250788123456', 'type' => 'template'], ['X-API-Key' => 'test-key'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['template']);

        Queue::assertNothingPushed();
    }

    public function test_it_shows_a_message_by_its_uuid(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        $this->getJson("/api/v1/messages/{$message->uuid}", ['X-API-Key' => 'test-key'])
            ->assertOk()
            ->assertJsonPath('data.id', $message->uuid)
            ->assertJsonPath('data.status', MessageStatus::Sent->value)
            ->assertJsonPath('data.whatsapp_message_id', $message->provider_message_id);

        $this->getJson("/api/v1/messages/{$message->id}", ['X-API-Key' => 'test-key'])
            ->assertNotFound();
    }

    public function test_it_lists_messages_filtered_by_phone_and_direction(): void
    {
        WhatsAppMessage::factory()->create(['to' => '250788000001']);
        WhatsAppMessage::factory()->create(['to' => '250788000002']);
        WhatsAppMessage::factory()->create([
            'direction' => 'inbound', 'from' => '250788000001', 'to' => '15550001111', 'status' => 'received',
        ]);

        $this->getJson('/api/v1/messages?phone=%2B250788000001', ['X-API-Key' => 'test-key'])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/messages?phone=250788000001&direction=inbound', ['X-API-Key' => 'test-key'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.direction', 'inbound');
    }

    public function test_it_does_not_accept_inbound_only_types_for_sending(): void
    {
        $this->postJson('/api/v1/messages', ['to' => '250788123456', 'type' => 'image'], ['X-API-Key' => 'test-key'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }
}
