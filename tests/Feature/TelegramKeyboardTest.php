<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Services\TelegramKeyboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TelegramKeyboardTest extends TestCase
{
    use RefreshDatabase;

    protected $keyboardService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->keyboardService = new TelegramKeyboardService();
    }

    /** @test */
    public function it_creates_main_keyboard_with_correct_buttons()
    {
        $keyboard = $this->keyboardService->getMainKeyboard();

        $this->assertArrayHasKey('keyboard', $keyboard);
        $this->assertArrayHasKey('resize_keyboard', $keyboard);
        $this->assertArrayHasKey('one_time_keyboard', $keyboard);
        $this->assertArrayHasKey('selective', $keyboard);

        $this->assertTrue($keyboard['resize_keyboard']);
        $this->assertFalse($keyboard['one_time_keyboard']);
        $this->assertFalse($keyboard['selective']);

        // Проверяем наличие всех кнопок
        $buttons = [];
        foreach ($keyboard['keyboard'] as $row) {
            foreach ($row as $button) {
                $buttons[] = $button['text'];
            }
        }

        $expectedButtons = [
            '⚽ Добавить матч',
            '👤 Изменить свои данные',
            '📊 Моя статистика игр',
            '❓ Помощь'
        ];

        foreach ($expectedButtons as $expectedButton) {
            $this->assertContains($expectedButton, $buttons);
        }
    }

    /** @test */
    public function it_creates_main_inline_keyboard_with_correct_buttons()
    {
        $keyboard = $this->keyboardService->getMainInlineKeyboard();

        $this->assertArrayHasKey('inline_keyboard', $keyboard);

        // Проверяем наличие всех кнопок
        $buttons = [];
        foreach ($keyboard['inline_keyboard'] as $row) {
            foreach ($row as $button) {
                $buttons[] = $button['text'];
            }
        }

        $expectedButtons = [
            '⚽ Добавить матч',
            '👤 Изменить данные',
            '📊 Моя статистика',
            '❓ Помощь'
        ];

        foreach ($expectedButtons as $expectedButton) {
            $this->assertContains($expectedButton, $buttons);
        }
    }

    /** @test */
    public function it_creates_add_match_keyboard_with_sports()
    {
        $keyboard = $this->keyboardService->getAddMatchKeyboard();

        $this->assertArrayHasKey('inline_keyboard', $keyboard);

        // Проверяем наличие кнопок видов спорта
        $buttons = [];
        foreach ($keyboard['inline_keyboard'] as $row) {
            foreach ($row as $button) {
                $buttons[] = $button['text'];
            }
        }

        $expectedSports = [
            // '🏟️ Футбол',
            // '🏀 Баскетбол',
            // '🏐 Волейбол',
            '🏓 Теннис',
            // '🔙 Назад'
        ];

        foreach ($expectedSports as $expectedSport) {
            $this->assertContains($expectedSport, $buttons);
        }
    }

    /** @test */
    public function it_creates_edit_profile_keyboard_with_fields()
    {
        $keyboard = $this->keyboardService->getEditProfileKeyboard();

        $this->assertArrayHasKey('inline_keyboard', $keyboard);

        // Проверяем наличие кнопок редактирования
        $buttons = [];
        foreach ($keyboard['inline_keyboard'] as $row) {
            foreach ($row as $button) {
                $buttons[] = $button['text'];
            }
        }

        $expectedFields = [
            '✏️ Изменить имя',
            '✏️ Изменить фамилию',
            '✏️ Изменить телефон',
            '✏️ Изменить email',
            '🔙 Назад'
        ];

        foreach ($expectedFields as $expectedField) {
            $this->assertContains($expectedField, $buttons);
        }
    }

    /** @test */
    public function it_returns_json_encoded_keyboard()
    {
        $keyboard = $this->keyboardService->getMainKeyboard();
        $jsonKeyboard = json_encode($keyboard);

        $this->assertIsString($jsonKeyboard);
        $this->assertNotEmpty($jsonKeyboard);

        // Проверяем, что JSON валидный
        $decoded = json_decode($jsonKeyboard, true);
        $this->assertNotNull($decoded);
        $this->assertArrayHasKey('keyboard', $decoded);
    }
} 