<?php

namespace App\Services;

class MatchServiceFactory
{
    /**
     * Создать сервис матча для указанного вида спорта
     */
    public static function create(string $sport): MatchService
    {
        return match ($sport) {
            'tennis' => new TennisMatchService(),
            'football' => new FootballMatchService(),
            'basketball' => new BasketballMatchService(),
            'volleyball' => new VolleyballMatchService(),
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