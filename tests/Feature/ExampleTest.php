<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_home_page_redirects_to_the_console(): void
    {
        $this->get('/')->assertRedirect('/console');
    }

    public function test_the_console_shows_setup_status_without_secrets(): void
    {
        config(['app.api_key' => 'super-secret-key', 'services.whatsapp.app_secret' => null]);

        $this->get('/console')
            ->assertOk()
            ->assertSee('WhatsApp API console')
            ->assertSee(route('webhooks.whatsapp'))
            ->assertDontSee('super-secret-key');
    }
}
