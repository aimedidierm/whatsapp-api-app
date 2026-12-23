<?php

namespace Database\Factories;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\WhatsAppMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppMessage>
 */
class WhatsAppMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'to' => '2507'.fake()->numerify('########'),
            'type' => MessageType::Text,
            'body' => fake()->sentence(),
            'template' => null,
            'status' => MessageStatus::Queued,
        ];
    }

    /**
     * Indicate that the message uses an approved template.
     */
    public function template(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => MessageType::Template,
            'body' => null,
            'template' => [
                'name' => 'hello_world',
                'language' => 'en_US',
                'components' => [],
            ],
        ]);
    }

    /**
     * Indicate that WhatsApp accepted the message.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MessageStatus::Sent,
            'provider_message_id' => 'wamid.'.fake()->unique()->sha1(),
            'sent_at' => now(),
        ]);
    }
}
