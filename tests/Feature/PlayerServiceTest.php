<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Services\PlayerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class PlayerServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $playerService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->playerService = new PlayerService();
    }

    /** @test */
    public function it_checks_if_user_is_registered()
    {
        // Создаем тестового игрока
        $player = Player::factory()->create([
            'telegram_id' => 123456789,
            'first_name' => 'Иван',
            'last_name' => 'Иванов'
        ]);

        $this->assertTrue($this->playerService->isRegisteredUser(123456789));
        $this->assertFalse($this->playerService->isRegisteredUser(999999999));
    }

    /** @test */
    public function it_gets_player_by_telegram_id()
    {
        $player = Player::factory()->create([
            'telegram_id' => 123456789,
            'first_name' => 'Петр',
            'last_name' => 'Петров'
        ]);

        $foundPlayer = $this->playerService->getPlayerByTelegramId(123456789);
        
        $this->assertNotNull($foundPlayer);
        $this->assertEquals('Петр', $foundPlayer->first_name);
        $this->assertEquals('Петров', $foundPlayer->last_name);
    }

    /** @test */
    public function it_starts_edit_profile_process()
    {
        $player = Player::factory()->create([
            'telegram_id' => 123456789,
            'first_name' => 'Анна',
            'last_name' => 'Сидорова'
        ]);

        $result = $this->playerService->startEditProfile(123456789);

        $this->assertEquals('started', $result['status']);
        $this->assertEquals('Выберите поле для редактирования:', $result['message']);
        $this->assertEquals($player->id, $result['player']->id);

        // Проверяем, что данные сохранены в кэше
        $editState = $this->playerService->getEditState(123456789);
        $this->assertNotNull($editState);
        $this->assertEquals('select_field', $editState['step']);
        $this->assertEquals($player->id, $editState['player_id']);
    }

    /** @test */
    public function it_returns_error_for_non_existent_user()
    {
        $result = $this->playerService->startEditProfile(999999999);

        $this->assertEquals('error', $result['status']);
        $this->assertEquals('Пользователь не найден', $result['message']);
    }

    /** @test */
    public function it_validates_edit_data_correctly()
    {
        // Тест валидации имени
        $validation = $this->playerService->validateEditData('first_name', 'Иван');
        $this->assertTrue($validation['valid']);

        $validation = $this->playerService->validateEditData('first_name', '');
        $this->assertFalse($validation['valid']);

        // Тест валидации телефона
        $validation = $this->playerService->validateEditData('phone', '+79991234567');
        $this->assertTrue($validation['valid']);

        $validation = $this->playerService->validateEditData('phone', '1234567890');
        $this->assertFalse($validation['valid']);

        // Тест валидации email
        $validation = $this->playerService->validateEditData('email', 'test@example.com');
        $this->assertTrue($validation['valid']);

        $validation = $this->playerService->validateEditData('email', 'invalid-email');
        $this->assertFalse($validation['valid']);

        // Тест валидации даты рождения
        $validation = $this->playerService->validateEditData('birth_date', '15.03.1990');
        $this->assertTrue($validation['valid']);

        $validation = $this->playerService->validateEditData('birth_date', '1990-03-15');
        $this->assertFalse($validation['valid']);
    }

    /** @test */
    public function it_completes_edit_profile_successfully()
    {
        $player = Player::factory()->create([
            'telegram_id' => 123456789,
            'first_name' => 'Старое',
            'last_name' => 'Имя'
        ]);

        // Начинаем процесс редактирования
        $this->playerService->startEditProfile(123456789);
        
        // Обновляем данные
        $this->playerService->updateEditData(123456789, 'first_name', 'Новое');
        $this->playerService->updateEditData(123456789, 'last_name', 'Имя');

        // Завершаем редактирование
        $result = $this->playerService->completeEditProfile(123456789);

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('Профиль успешно обновлен!', $result['message']);

        // Проверяем, что данные обновились в базе
        $player->refresh();
        $this->assertEquals('Новое', $player->first_name);
        $this->assertEquals('Имя', $player->last_name);

        // Проверяем, что кэш очистился
        $editState = $this->playerService->getEditState(123456789);
        $this->assertNull($editState);
    }

    /** @test */
    public function it_cancels_edit_profile()
    {
        $player = Player::factory()->create([
            'telegram_id' => 123456789
        ]);

        // Начинаем процесс редактирования
        $this->playerService->startEditProfile(123456789);
        
        // Проверяем, что данные в кэше
        $editState = $this->playerService->getEditState(123456789);
        $this->assertNotNull($editState);

        // Отменяем редактирование
        $result = $this->playerService->cancelEditProfile(123456789);

        $this->assertEquals('cancelled', $result['status']);
        $this->assertEquals('Редактирование профиля отменено.', $result['message']);

        // Проверяем, что кэш очистился
        $editState = $this->playerService->getEditState(123456789);
        $this->assertNull($editState);
    }

    /** @test */
    public function it_gets_player_stats()
    {
        $player = Player::factory()->create([
            'telegram_id' => 123456789,
            'first_name' => 'Тест',
            'last_name' => 'Игрок'
        ]);

        $stats = $this->playerService->getPlayerStats(123456789);

        $this->assertEquals('success', $stats['status']);
        $this->assertEquals($player->id, $stats['player']->id);
        $this->assertArrayHasKey('total_matches', $stats['stats']);
        $this->assertArrayHasKey('wins', $stats['stats']);
        $this->assertArrayHasKey('losses', $stats['stats']);
        $this->assertArrayHasKey('draws', $stats['stats']);
        $this->assertArrayHasKey('win_rate', $stats['stats']);
    }

    /** @test */
    public function it_returns_error_for_stats_of_non_existent_user()
    {
        $stats = $this->playerService->getPlayerStats(999999999);

        $this->assertEquals('error', $stats['status']);
        $this->assertEquals('Пользователь не найден', $stats['message']);
    }

    /** @test */
    public function it_gets_edit_step_instructions()
    {
        // Тест инструкции для выбора поля
        $instruction = $this->playerService->getEditStepInstruction('select_field');
        
        $this->assertEquals('Выберите поле для редактирования:', $instruction['message']);
        $this->assertArrayHasKey('keyboard', $instruction);

        // Тест инструкции для ввода значения
        $instruction = $this->playerService->getEditStepInstruction('enter_value', 'first_name');
        
        $this->assertEquals('Введите новое имя:', $instruction['message']);
        $this->assertEquals('required|string|max:255', $instruction['validation']);
        $this->assertFalse($instruction['optional']);

        // Тест инструкции для необязательного поля
        $instruction = $this->playerService->getEditStepInstruction('enter_value', 'nickname');
        
        $this->assertEquals('Введите новый псевдоним (необязательно):', $instruction['message']);
        $this->assertTrue($instruction['optional']);
    }
} 