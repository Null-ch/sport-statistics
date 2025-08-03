<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TelegramWebhookTest extends TestCase
{
    /**
     * Тест получения информации о webhook
     */
    public function test_can_get_webhook_info(): void
    {
        $response = $this->get('/api/telegram/webhook-info');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'webhook_info'
        ]);
    }

    /**
     * Тест установки webhook
     */
    public function test_can_set_webhook(): void
    {
        $response = $this->post('/api/telegram/set-webhook', [
            'url' => 'https://example.com/api/telegram/webhook'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'url'
        ]);
    }

    /**
     * Тест удаления webhook
     */
    public function test_can_delete_webhook(): void
    {
        $response = $this->delete('/api/telegram/delete-webhook');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message'
        ]);
    }

    /**
     * Тест обработки webhook от Telegram
     */
    public function test_can_handle_webhook(): void
    {
        $webhookData = [
            'update_id' => 123456789,
            'message' => [
                'message_id' => 1,
                'from' => [
                    'id' => 123456,
                    'first_name' => 'Test',
                    'username' => 'testuser'
                ],
                'chat' => [
                    'id' => 123456,
                    'type' => 'private'
                ],
                'date' => time(),
                'text' => '/start'
            ]
        ];

        $response = $this->post('/api/telegram/webhook', $webhookData);

        $response->assertStatus(200);
        $response->assertSee('OK');
    }
}
