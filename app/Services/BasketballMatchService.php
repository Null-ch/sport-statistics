<?php

namespace App\Services;

use App\Models\Player;

class BasketballMatchService extends MatchService
{
    /**
     * Получить название вида спорта
     */
    public function getSportName(): string
    {
        return 'баскетбол';
    }

    /**
     * Получить эмодзи вида спорта
     */
    public function getSportEmoji(): string
    {
        return '🏀';
    }

    /**
     * Получить клавиатуру для выбора формата матча
     */
    public function getMatchFormatKeyboard(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🏀 4 четверти', 'callback_data' => 'match_format_4_quarters'],
                    ['text' => '🏆 Турнирный матч', 'callback_data' => 'match_format_tournament']
                ],
                [
                    ['text' => '🔙 Назад', 'callback_data' => 'back_to_opponent_search']
                ]
            ]
        ];
    }

    /**
     * Получить клавиатуру для ввода счета
     */
    public function getScoreInputKeyboard(int $roundNumber = 1): array
    {
        // Заглушка - пока не реализовано
        return [
            'inline_keyboard' => [
                [['text' => '🔙 Функция в разработке, вернуться назад', 'callback_data' => 'back_to_opponent_search']]
            ]
        ];
    }

    /**
     * Валидация счета матча
     */
    public function validateScore(array $score, string $format = ''): array
    {
        // Заглушка - пока не реализовано
        return ['Функция в разработке'];
    }

    /**
     * Создать матч
     */
    public function createMatch(int $player1Id, int $player2Id, array $score, ?int $tournamentId = null)
    {
        // Заглушка - пока не реализовано
        throw new \Exception('Функция создания баскетбольного матча в разработке');
    }

    /**
     * Получить форматированный текст счета матча
     */
    public function getMatchScoreDisplayText(array $score): string
    {
        // Заглушка - пока не реализовано
        return 'Функция в разработке';
    }

    /**
     * Получить сообщение для выбора формата матча
     */
    public function getMatchFormatMessage(): string
    {
        return 'Игрок найден! Выберите формат матча:';
    }

    /**
     * Получить сообщение для ввода счета
     */
    public function getScoreInputMessage(int $roundNumber = 1): string
    {
        return "Введите счет матча:";
    }

    /**
     * Получить сообщение для подтверждения матча
     */
    public function getMatchConfirmationMessage(Player $player1, Player $player2, array $score, string $format): string
    {
        return "📋 Подтвердите результаты матча:\n\n" .
               $this->getPlayersDisplayText($player1, $player2) . "\n" .
               "Счет: " . $this->getMatchScoreDisplayText($score);
    }
} 