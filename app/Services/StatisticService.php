<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Collection;

abstract class StatisticService
{
    protected string $sport;
    protected string $modelClass;

    public function __construct(string $sport, string $modelClass)
    {
        $this->sport = $sport;
        $this->modelClass = $modelClass;
    }

    /**
     * Получить общую статистику игрока
     */
    public function getPlayerStatistics(int $playerId): array
    {
        $matches = $this->getPlayerMatches($playerId);
        
        return [
            'total_matches' => $matches->count(),
            'wins' => $this->getPlayerWins($playerId),
            'losses' => $this->getPlayerLosses($playerId),
            'win_rate' => $this->calculateWinRate($playerId),
            'recent_matches' => $this->getRecentMatches($playerId, 5),
            'opponents' => $this->getPlayerOpponents($playerId),
        ];
    }

    /**
     * Получить матчи игрока
     */
    protected function getPlayerMatches(int $playerId): Collection
    {
        // Проверяем, существует ли класс модели
        if (!class_exists($this->modelClass)) {
            return collect([]);
        }
        
        return $this->modelClass::where('player1_id', $playerId)
            ->orWhere('player2_id', $playerId)
            ->orderBy('match_date', 'desc')
            ->get();
    }

    /**
     * Получить количество побед игрока
     */
    protected function getPlayerWins(int $playerId): int
    {
        // Проверяем, существует ли класс модели
        if (!class_exists($this->modelClass)) {
            return 0;
        }
        
        return $this->modelClass::where('winner_id', $playerId)->count();
    }

    /**
     * Получить количество поражений игрока
     */
    protected function getPlayerLosses(int $playerId): int
    {
        // Проверяем, существует ли класс модели
        if (!class_exists($this->modelClass)) {
            return 0;
        }
        
        $totalMatches = $this->modelClass::where('player1_id', $playerId)
            ->orWhere('player2_id', $playerId)
            ->count();
        
        return $totalMatches - $this->getPlayerWins($playerId);
    }

    /**
     * Рассчитать процент побед
     */
    protected function calculateWinRate(int $playerId): float
    {
        $totalMatches = $this->modelClass::where('player1_id', $playerId)
            ->orWhere('player2_id', $playerId)
            ->count();
        
        if ($totalMatches === 0) {
            return 0.0;
        }
        
        $wins = $this->getPlayerWins($playerId);
        return round(($wins / $totalMatches) * 100, 2);
    }

    /**
     * Получить последние матчи игрока
     */
    protected function getRecentMatches(int $playerId, int $limit = 5): Collection
    {
        // Проверяем, существует ли класс модели
        if (!class_exists($this->modelClass)) {
            return collect([]);
        }
        
        return $this->modelClass::where('player1_id', $playerId)
            ->orWhere('player2_id', $playerId)
            ->orderBy('match_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Получить список соперников игрока
     */
    protected function getPlayerOpponents(int $playerId): Collection
    {
        $matches = $this->getPlayerMatches($playerId);
        
        if ($matches->isEmpty()) {
            return collect([]);
        }
        
        $opponentIds = $matches->map(function ($match) use ($playerId) {
            return $match->player1_id === $playerId ? $match->player2_id : $match->player1_id;
        })->unique();
        
        return Player::whereIn('id', $opponentIds)->get();
    }

    /**
     * Получить статистику по видам спорта
     */
    public static function getSportsStatistics(): array
    {
        $supportedSports = MatchServiceFactory::getSupportedSports();
        
        $statistics = [];
        
        foreach (array_keys($supportedSports) as $sport) {
            $statistics[$sport] = [
                'total_matches' => self::getTotalMatchesForSport($sport),
                'total_players' => self::getTotalPlayersForSport($sport),
                'recent_activity' => self::getRecentActivityForSport($sport),
            ];
        }
        
        return $statistics;
    }

    /**
     * Получить общее количество матчей для вида спорта
     */
    protected static function getTotalMatchesForSport(string $sport): int
    {
        $modelClass = self::getModelClassForSport($sport);
        
        // Проверяем, существует ли класс модели
        if (!class_exists($modelClass)) {
            return 0;
        }
        
        return $modelClass::count();
    }

    /**
     * Получить количество уникальных игроков для вида спорта
     */
    protected static function getTotalPlayersForSport(string $sport): int
    {
        $modelClass = self::getModelClassForSport($sport);
        
        // Проверяем, существует ли класс модели
        if (!class_exists($modelClass)) {
            return 0;
        }
        
        $player1Ids = $modelClass::distinct('player1_id')->pluck('player1_id');
        $player2Ids = $modelClass::distinct('player2_id')->pluck('player2_id');
        
        return $player1Ids->merge($player2Ids)->unique()->count();
    }

    /**
     * Получить недавнюю активность для вида спорта
     */
    protected static function getRecentActivityForSport(string $sport): array
    {
        $modelClass = self::getModelClassForSport($sport);
        
        // Проверяем, существует ли класс модели
        if (!class_exists($modelClass)) {
            return [
                'recent_matches' => 0,
                'last_match_date' => null,
            ];
        }
        
        $recentMatches = $modelClass::orderBy('match_date', 'desc')
            ->limit(5)
            ->get();
        
        return [
            'recent_matches' => $recentMatches->count(),
            'last_match_date' => $recentMatches->first()?->match_date,
        ];
    }

    /**
     * Получить класс модели для вида спорта
     */
    protected static function getModelClassForSport(string $sport): string
    {
        $modelName = ucfirst($sport) . 'Match';
        return "App\\Models\\{$modelName}";
    }

    /**
     * Получить название вида спорта
     */
    abstract public function getSportName(): string;

    /**
     * Получить эмодзи вида спорта
     */
    abstract public function getSportEmoji(): string;
} 