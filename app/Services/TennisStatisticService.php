<?php

namespace App\Services;

use App\Models\Player;
use App\Models\TennisMatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class TennisStatisticService extends StatisticService
{
    public function __construct()
    {
        parent::__construct('tennis', TennisMatch::class);
    }

    /**
     * Получить название вида спорта
     */
    public function getSportName(): string
    {
        return 'теннис';
    }

    /**
     * Получить эмодзи вида спорта
     */
    public function getSportEmoji(): string
    {
        return '🎾';
    }

    /**
     * Получить детальную статистику игрока по теннису
     */
    public function getDetailedPlayerStatistics(int $playerId): array
    {
        $basicStats = $this->getPlayerStatistics($playerId);
        $matches = $this->getPlayerMatches($playerId);
        
        $detailedStats = [
            'basic_stats' => $basicStats,
            'sets_won' => $this->getSetsWon($playerId),
            'sets_lost' => $this->getSetsLost($playerId),
            'games_won' => $this->getGamesWon($playerId),
            'games_lost' => $this->getGamesLost($playerId),
            'match_formats' => $this->getMatchFormatsStats($playerId),
            'head_to_head' => $this->getHeadToHeadStats($playerId),
            'monthly_stats' => $this->getMonthlyStats($playerId),
        ];
        
        return $detailedStats;
    }

    /**
     * Получить количество выигранных сетов
     */
    protected function getSetsWon(int $playerId): int
    {
        $matches = $this->getPlayerMatches($playerId);
        $setsWon = 0;
        
        foreach ($matches as $match) {
            $score = $match->score;
            $isPlayer1 = $match->player1_id === $playerId;
            
            foreach ($score as $set) {
                // Проверяем, что сет содержит нужные поля
                if (!is_array($set) || !isset($set['player1_score']) || !isset($set['player2_score'])) {
                    continue;
                }
                
                $player1Score = $set['player1_score'];
                $player2Score = $set['player2_score'];
                
                if ($isPlayer1) {
                    if ($player1Score > $player2Score) {
                        $setsWon++;
                    }
                } else {
                    if ($player2Score > $player1Score) {
                        $setsWon++;
                    }
                }
            }
        }
        
        return $setsWon;
    }

    /**
     * Получить количество проигранных сетов
     */
    protected function getSetsLost(int $playerId): int
    {
        $matches = $this->getPlayerMatches($playerId);
        $setsLost = 0;
        
        foreach ($matches as $match) {
            $score = $match->score;
            $isPlayer1 = $match->player1_id === $playerId;
            
            foreach ($score as $set) {
                // Проверяем, что сет содержит нужные поля
                if (!is_array($set) || !isset($set['player1_score']) || !isset($set['player2_score'])) {
                    continue;
                }
                
                $player1Score = $set['player1_score'];
                $player2Score = $set['player2_score'];
                
                if ($isPlayer1) {
                    if ($player1Score < $player2Score) {
                        $setsLost++;
                    }
                } else {
                    if ($player2Score < $player1Score) {
                        $setsLost++;
                    }
                }
            }
        }
        
        return $setsLost;
    }

    /**
     * Получить количество выигранных геймов
     */
    protected function getGamesWon(int $playerId): int
    {
        $matches = $this->getPlayerMatches($playerId);
        $gamesWon = 0;
        
        foreach ($matches as $match) {
            $score = $match->score;
            $isPlayer1 = $match->player1_id === $playerId;
            
            foreach ($score as $set) {
                // Проверяем, что сет содержит нужные поля
                if (!is_array($set) || !isset($set['player1_score']) || !isset($set['player2_score'])) {
                    continue;
                }
                
                if ($isPlayer1) {
                    $gamesWon += $set['player1_score'];
                } else {
                    $gamesWon += $set['player2_score'];
                }
            }
        }
        
        return $gamesWon;
    }

    /**
     * Получить количество проигранных геймов
     */
    protected function getGamesLost(int $playerId): int
    {
        $matches = $this->getPlayerMatches($playerId);
        $gamesLost = 0;
        
        foreach ($matches as $match) {
            $score = $match->score;
            $isPlayer1 = $match->player1_id === $playerId;
            
            foreach ($score as $set) {
                // Проверяем, что сет содержит нужные поля
                if (!is_array($set) || !isset($set['player1_score']) || !isset($set['player2_score'])) {
                    continue;
                }
                
                if ($isPlayer1) {
                    $gamesLost += $set['player2_score'];
                } else {
                    $gamesLost += $set['player1_score'];
                }
            }
        }
        
        return $gamesLost;
    }

    /**
     * Получить статистику по форматам матчей
     */
    protected function getMatchFormatsStats(int $playerId): array
    {
        $matches = $this->getPlayerMatches($playerId);
        $formats = [
            'best_of_3' => ['total' => 0, 'wins' => 0],
            'best_of_5' => ['total' => 0, 'wins' => 0],
        ];
        
        foreach ($matches as $match) {
            $score = $match->score;
            // Определяем формат по количеству сетов
            $format = count($score) <= 3 ? 'best_of_3' : 'best_of_5';
            $isWinner = $match->winner_id === $playerId;
            
            $formats[$format]['total']++;
            if ($isWinner) {
                $formats[$format]['wins']++;
            }
        }
        
        return $formats;
    }

    /**
     * Получить статистику head-to-head с соперниками
     */
    protected function getHeadToHeadStats(int $playerId): array
    {
        $matches = $this->getPlayerMatches($playerId);
        $headToHead = [];
        
        foreach ($matches as $match) {
            $opponentId = $match->player1_id === $playerId ? $match->player2_id : $match->player1_id;
            $opponent = Player::find($opponentId);
            
            if (!$opponent) {
                continue; // Пропускаем матчи с несуществующими игроками
            }
            
            if (!isset($headToHead[$opponentId])) {
                $headToHead[$opponentId] = [
                    'opponent_name' => $opponent->full_name,
                    'total_matches' => 0,
                    'wins' => 0,
                    'losses' => 0,
                ];
            }
            
            $headToHead[$opponentId]['total_matches']++;
            if ($match->winner_id === $playerId) {
                $headToHead[$opponentId]['wins']++;
            } else {
                $headToHead[$opponentId]['losses']++;
            }
        }
        
        return $headToHead;
    }

    /**
     * Получить месячную статистику
     */
    protected function getMonthlyStats(int $playerId): array
    {
        $matches = $this->getPlayerMatches($playerId);
        $monthlyStats = [];
        
        foreach ($matches as $match) {
            $month = $match->match_date->format('Y-m');
            
            if (!isset($monthlyStats[$month])) {
                $monthlyStats[$month] = [
                    'total_matches' => 0,
                    'wins' => 0,
                    'losses' => 0,
                ];
            }
            
            $monthlyStats[$month]['total_matches']++;
            if ($match->winner_id === $playerId) {
                $monthlyStats[$month]['wins']++;
            } else {
                $monthlyStats[$month]['losses']++;
            }
        }
        
        return $monthlyStats;
    }

    /**
     * Получить топ игроков по количеству матчей
     */
    public function getTopPlayersByMatches(int $limit = 10): Collection
    {
        // Проверяем, существует ли модель TennisMatch
        if (!class_exists('App\\Models\\TennisMatch')) {
            return collect([]);
        }
        
        $player1Ids = TennisMatch::distinct('player1_id')->pluck('player1_id');
        $player2Ids = TennisMatch::distinct('player2_id')->pluck('player2_id');
        $allPlayerIds = $player1Ids->merge($player2Ids)->unique();
        
        $playersWithStats = [];
        
        foreach ($allPlayerIds as $playerId) {
            $matchesCount = TennisMatch::where('player1_id', $playerId)
                ->orWhere('player2_id', $playerId)
                ->count();
            
            $winsCount = TennisMatch::where('winner_id', $playerId)->count();
            
            $playersWithStats[] = [
                'player_id' => $playerId,
                'matches_count' => $matchesCount,
                'wins_count' => $winsCount,
                'win_rate' => $matchesCount > 0 ? round(($winsCount / $matchesCount) * 100, 2) : 0,
            ];
        }
        
        // Сортируем по количеству матчей
        usort($playersWithStats, function ($a, $b) {
            return $b['matches_count'] - $a['matches_count'];
        });
        
        return collect(array_slice($playersWithStats, 0, $limit));
    }

    /**
     * Получить топ игроков по проценту побед
     */
    public function getTopPlayersByWinRate(int $limit = 10): Collection
    {
        // Проверяем, существует ли модель TennisMatch
        if (!class_exists('App\\Models\\TennisMatch')) {
            return collect([]);
        }
        
        $player1Ids = TennisMatch::distinct('player1_id')->pluck('player1_id');
        $player2Ids = TennisMatch::distinct('player2_id')->pluck('player2_id');
        $allPlayerIds = $player1Ids->merge($player2Ids)->unique();
        
        $playersWithStats = [];
        
        foreach ($allPlayerIds as $playerId) {
            $matchesCount = TennisMatch::where('player1_id', $playerId)
                ->orWhere('player2_id', $playerId)
                ->count();
            
            $winsCount = TennisMatch::where('winner_id', $playerId)->count();
            
            if ($matchesCount >= 5) { // Минимум 5 матчей для включения в топ
                $playersWithStats[] = [
                    'player_id' => $playerId,
                    'matches_count' => $matchesCount,
                    'wins_count' => $winsCount,
                    'win_rate' => round(($winsCount / $matchesCount) * 100, 2),
                ];
            }
        }
        
        // Сортируем по проценту побед
        usort($playersWithStats, function ($a, $b) {
            return $b['win_rate'] - $a['win_rate'];
        });
        
        return collect(array_slice($playersWithStats, 0, $limit));
    }
} 