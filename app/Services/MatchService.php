<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Facades\Log;

abstract class MatchService
{
    /**
     * Поиск игрока по Telegram ID
     */
    public function findPlayerByTelegramId(string $telegramId): ?Player
    {
        return Player::where('telegram_id', $telegramId)->first();
    }

    /**
     * Поиск игрока по номеру телефона
     */
    public function findPlayerByPhone(string $phone): ?Player
    {
        // Нормализуем номер телефона
        $normalizedPhone = $this->normalizePhone($phone);
        return Player::where('phone', $normalizedPhone)->first();
    }

    /**
     * Нормализация номера телефона
     */
    protected function normalizePhone(string $phone): string
    {
        // Убираем все символы кроме цифр
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Если номер начинается с 8, заменяем на 7
        if (strlen($phone) === 11 && $phone[0] === '8') {
            $phone = '7' . substr($phone, 1);
        }
        
        return $phone;
    }

    /**
     * Получить клавиатуру для выбора способа поиска соперника
     */
    public function getOpponentSearchKeyboard(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🔍 Поиск по Telegram ID', 'callback_data' => 'search_opponent_telegram'],
                    ['text' => '📱 Поиск по номеру телефона', 'callback_data' => 'search_opponent_phone']
                ],
                [
                    ['text' => '🔙 Назад', 'callback_data' => 'back_to_sports']
                ]
            ]
        ];
    }

    /**
     * Получить форматированный текст для отображения игроков
     */
    public function getPlayersDisplayText(Player $player1, Player $player2): string
    {
        return "Игрок 1 - {$player1->full_name}, Игрок 2 - {$player2->full_name}";
    }

    /**
     * Получить название вида спорта
     */
    abstract public function getSportName(): string;

    /**
     * Получить эмодзи вида спорта
     */
    abstract public function getSportEmoji(): string;

    /**
     * Получить клавиатуру для выбора формата матча
     */
    abstract public function getMatchFormatKeyboard(): array;

    /**
     * Получить клавиатуру для ввода счета
     */
    abstract public function getScoreInputKeyboard(int $roundNumber = 1): array;

    /**
     * Валидация счета матча
     */
    abstract public function validateScore(array $score, string $format = ''): array;

    /**
     * Создать матч
     */
    abstract public function createMatch(int $player1Id, int $player2Id, array $score, ?int $tournamentId = null);

    /**
     * Получить форматированный текст счета матча
     */
    abstract public function getMatchScoreDisplayText(array $score): string;

    /**
     * Получить сообщение для выбора формата матча
     */
    abstract public function getMatchFormatMessage(): string;

    /**
     * Получить сообщение для ввода счета
     */
    abstract public function getScoreInputMessage(int $roundNumber = 1): string;

    /**
     * Получить сообщение для подтверждения матча
     */
    abstract public function getMatchConfirmationMessage(Player $player1, Player $player2, array $score, string $format): string;
} 