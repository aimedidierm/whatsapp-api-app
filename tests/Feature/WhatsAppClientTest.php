<?php

namespace Tests\Feature;

use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.access_token' => 'meta-token',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.api_version' => 'v23.0',
        ]);

        Http::preventStrayRequests();
    }

    public function test_it_sends_a_text_message(): void
    {
        Http::fake([
            'graph.facebook.com/v23.0/123456789/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.ABC']],
            ]),
        ]);

        $message = WhatsAppMessage::factory()->create(['to' => '250788123456', 'body' => 'Hello']);

        $this->assertSame('wamid.ABC', app(WhatsAppClient::class)->send($message));

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer meta-token')
            && $request['to'] === '250788123456'
            && $request['type'] === 'text'
            && $request['text']['body'] === 'Hello');
    }

    public function test_it_builds_a_template_payload(): void
    {
        $message = WhatsAppMessage::factory()->template()->make();

        $payload = app(WhatsAppClient::class)->payload($message);

        $this->assertSame('template', $payload['type']);
        $this->assertSame(['name' => 'hello_world', 'language' => ['code' => 'en_US']], $payload['template']);
    }

    public function test_it_throws_with_the_whatsapp_error_message(): void
    {
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Recipient phone number not in allowed list']], 400),
        ]);

        $this->expectException(WhatsAppException::class);
        $this->expectExceptionMessage('Recipient phone number not in allowed list');

        app(WhatsAppClient::class)->send(WhatsAppMessage::factory()->create());
    }

    public function test_it_requires_credentials(): void
    {
        config(['services.whatsapp.access_token' => null]);

        $this->expectExceptionMessage('WHATSAPP_ACCESS_TOKEN is not configured.');

        app(WhatsAppClient::class)->send(WhatsAppMessage::factory()->create());
    }

    public function test_fake_mode_does_not_call_whatsapp(): void
    {
        config(['services.whatsapp.fake' => true, 'services.whatsapp.access_token' => null]);

        $providerMessageId = app(WhatsAppClient::class)->send(WhatsAppMessage::factory()->create());

        $this->assertStringStartsWith('wamid.fake.', $providerMessageId);
        Http::assertNothingSent();
    }
}
