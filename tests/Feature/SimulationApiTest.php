<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.api_key' => 'test-key']);
    }

    public function test_it_simulates_an_incoming_message(): void
    {
        $this->postJson('/api/v1/simulate/incoming', [
            'from' => '250788123456',
            'body' => 'Hello there',
            'contact_name' => 'Aline',
        ], ['X-API-Key' => 'test-key'])
            ->assertCreated()
            ->assertJsonPath('data.direction', 'inbound')
            ->assertJsonPath('data.from', '250788123456')
            ->assertJsonPath('data.status', 'received')
            ->assertJsonPath('data.body', 'Hello there');
    }

    public function test_it_simulates_a_status_update(): void
    {
        $message = WhatsAppMessage::factory()->sent()->create();

        $this->postJson("/api/v1/simulate/messages/{$message->uuid}/status", ['status' => 'read'], ['X-API-Key' => 'test-key'])
            ->assertOk()
            ->assertJsonPath('data.status', 'read');

        $this->assertSame(MessageStatus::Read, $message->refresh()->status);
    }

    public function test_it_refuses_a_status_for_a_message_whatsapp_never_accepted(): void
    {
        $message = WhatsAppMessage::factory()->create();

        $this->postJson("/api/v1/simulate/messages/{$message->uuid}/status", ['status' => 'read'], ['X-API-Key' => 'test-key'])
            ->assertUnprocessable();
    }

    public function test_it_requires_the_api_key(): void
    {
        $this->postJson('/api/v1/simulate/incoming', ['from' => '250788123456', 'body' => 'Hi'])
            ->assertUnauthorized();
    }
}
