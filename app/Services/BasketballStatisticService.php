<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Collection;

class BasketballStatisticService extends StatisticService
{
    public function __construct()
    {
        parent::__construct('basketball', 'App\\Models\\BasketballMatch');
    }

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
     * Получить топ игроков по количеству матчей
     */
    public function getTopPlayersByMatches(int $limit = 10): Collection
    {
        // Заглушка - возвращаем пустую коллекцию
        return collect([]);
    }

    /**
     * Получить топ игроков по проценту побед
     */
    public function getTopPlayersByWinRate(int $limit = 10): Collection
    {
        // Заглушка - возвращаем пустую коллекцию
        return collect([]);
    }
} 