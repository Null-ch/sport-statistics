<?php

namespace App\Services;

class StatisticServiceFactory
{
    /**
     * Создать сервис статистики для указанного вида спорта
     */
    public static function create(string $sport): StatisticService
    {
        return match ($sport) {
            'tennis' => new TennisStatisticService(),
            'football' => new FootballStatisticService(),
            'basketball' => new BasketballStatisticService(),
            'volleyball' => new VolleyballStatisticService(),
            default => throw new \InvalidArgumentException("Неподдерживаемый вид спорта: {$sport}")
        };
    }

    /**
     * Получить список поддерживаемых видов спорта
     */
    public static function getSupportedSports(): array
    {
        return [
            'tennis' => '🎾 Теннис',
            // 'football' => '⚽ Футбол',
            // 'basketball' => '🏀 Баскетбол',
            // 'volleyball' => '🏐 Волейбол'
        ];
    }
} 