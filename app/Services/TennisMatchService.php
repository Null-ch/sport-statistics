<?php

namespace App\Services;

use App\Models\Player;
use App\Models\TennisMatch;
use Illuminate\Support\Facades\Log;

class TennisMatchService extends MatchService
{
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
     * Получить клавиатуру для выбора количества сетов
     */
    public function getMatchFormatKeyboard(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🎾 До 2 сетов (лучший из 3)', 'callback_data' => 'match_format_best_of_3'],
                    ['text' => '🏆 До 3 сетов (лучший из 5)', 'callback_data' => 'match_format_best_of_5']
                ],
                [
                    ['text' => '🔙 Назад', 'callback_data' => 'back_to_opponent_search']
                ]
            ]
        ];
    }

    /**
     * Получить клавиатуру для выбора счета в сете (до 6-6)
     */
    public function getScoreInputKeyboard(int $setNumber = 1): array
    {
        $keyboard = [];
        
        // Генерируем возможные счета для сета
        for ($i = 0; $i <= 6; $i++) {
            for ($j = 0; $j <= 6; $j++) {
                // Пропускаем невозможные счета
                if ($i === 6 && $j === 6) {
                    // 6-6 требует тай-брейк
                    continue;
                }
                if ($i === 6 && $j >= 0 && $j <= 4) {
                    // 6-0, 6-1, 6-2, 6-3, 6-4 - нормальные окончания
                    $keyboard[] = [['text' => "{$i}-{$j}", 'callback_data' => "set_score_{$setNumber}_{$i}_{$j}"]];
                } elseif ($j === 6 && $i >= 0 && $i <= 4) {
                    // 0-6, 1-6, 2-6, 3-6, 4-6 - нормальные окончания
                    $keyboard[] = [['text' => "{$i}-{$j}", 'callback_data' => "set_score_{$setNumber}_{$i}_{$j}"]];
                } elseif ($i === 7 && $j === 5) {
                    // 7-5
                    $keyboard[] = [['text' => "{$i}-{$j}", 'callback_data' => "set_score_{$setNumber}_{$i}_{$j}"]];
                } elseif ($j === 7 && $i === 5) {
                    // 5-7
                    $keyboard[] = [['text' => "{$i}-{$j}", 'callback_data' => "set_score_{$setNumber}_{$i}_{$j}"]];
                }
            }
        }
        
        // Добавляем тай-брейк варианты (7-6 с разными счетами тай-брейка)
        for ($tb = 0; $tb <= 10; $tb++) {
            if ($tb <= 7) {
                $keyboard[] = [['text' => "7-6({$tb})", 'callback_data' => "set_score_{$setNumber}_7_6_{$tb}"]];
                $keyboard[] = [['text' => "6-7({$tb})", 'callback_data' => "set_score_{$setNumber}_6_7_{$tb}"]];
            }
        }
        
        // Добавляем кнопку "Назад"
        $keyboard[] = [['text' => '🔙 Назад', 'callback_data' => 'back_to_opponent_search']];
        
        return [
            'inline_keyboard' => $keyboard
        ];
    }

    /**
     * Создать теннисный матч
     */
    public function createMatch(int $player1Id, int $player2Id, array $score, ?int $tournamentId = null): TennisMatch
    {
        // Определяем победителя на основе счета
        $winnerId = $this->determineWinner($score, $player1Id, $player2Id);
        
        return TennisMatch::create([
            'player1_id' => $player1Id,
            'player2_id' => $player2Id,
            'winner_id' => $winnerId,
            'tournament_id' => $tournamentId,
            'match_date' => now()->toDateString(),
            'score' => $score,
        ]);
    }

    /**
     * Определить победителя на основе счета
     */
    private function determineWinner(array $score, int $player1Id, int $player2Id): int
    {
        $player1Sets = 0;
        $player2Sets = 0;
        
        foreach ($score as $set) {
            if (isset($set['player1_score']) && isset($set['player2_score'])) {
                if ($set['player1_score'] > $set['player2_score']) {
                    $player1Sets++;
                } else {
                    $player2Sets++;
                }
            }
        }
        
        return $player1Sets > $player2Sets ? $player1Id : $player2Id;
    }

    /**
     * Валидация счета теннисного матча
     */
    public function validateScore(array $score, string $format = 'best_of_3'): array
    {
        $errors = [];
        $maxSets = $format === 'best_of_5' ? 5 : 3;
        $setsToWin = $format === 'best_of_5' ? 3 : 2;
        
        if (count($score) > $maxSets) {
            $errors[] = "Максимальное количество сетов: {$maxSets}";
        }
        
        $player1Sets = 0;
        $player2Sets = 0;
        
        foreach ($score as $setIndex => $set) {
            if (!isset($set['player1_score']) || !isset($set['player2_score'])) {
                $errors[] = "Неверный формат счета для сета " . ($setIndex + 1);
                continue;
            }
            
            $p1Score = $set['player1_score'];
            $p2Score = $set['player2_score'];
            
            // Валидация счета сета
            if (!$this->isValidSetScore($p1Score, $p2Score)) {
                $errors[] = "Неверный счет в сете " . ($setIndex + 1) . ": {$p1Score}-{$p2Score}";
            }
            
            // Подсчет выигранных сетов
            if ($p1Score > $p2Score) {
                $player1Sets++;
            } else {
                $player2Sets++;
            }
        }
        
        // Проверка, что матч завершен
        if ($player1Sets < $setsToWin && $player2Sets < $setsToWin) {
            $errors[] = "Матч не завершен. Нужно выиграть {$setsToWin} сета";
        }
        
        // Проверка, что нет лишних сетов
        if ($player1Sets >= $setsToWin && $player2Sets >= $setsToWin) {
            $errors[] = "Невозможно, чтобы оба игрока выиграли {$setsToWin} сета";
        }
        
        return $errors;
    }

    /**
     * Проверка валидности счета сета
     */
    private function isValidSetScore(int $score1, int $score2): bool
    {
        // Нормальные окончания: 6-0, 6-1, 6-2, 6-3, 6-4
        if (($score1 === 6 && $score2 >= 0 && $score2 <= 4) ||
            ($score2 === 6 && $score1 >= 0 && $score1 <= 4)) {
            return true;
        }
        
        // 7-5, 5-7
        if (($score1 === 7 && $score2 === 5) || ($score2 === 7 && $score1 === 5)) {
            return true;
        }
        
        // 7-6, 6-7 (с тай-брейком)
        if (($score1 === 7 && $score2 === 6) || ($score2 === 7 && $score1 === 6)) {
            return true;
        }
        
        return false;
    }

    /**
     * Получить форматированный текст счета матча
     */
    public function getMatchScoreDisplayText(array $score): string
    {
        $sets = [];
        foreach ($score as $set) {
            if (isset($set['player1_score']) && isset($set['player2_score'])) {
                $p1Score = $set['player1_score'];
                $p2Score = $set['player2_score'];
                
                if (isset($set['tiebreak_score'])) {
                    $sets[] = "{$p1Score}-{$p2Score}({$set['tiebreak_score']})";
                } else {
                    $sets[] = "{$p1Score}-{$p2Score}";
                }
            }
        }
        
        return implode(', ', $sets);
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
    public function getScoreInputMessage(int $setNumber = 1): string
    {
        return "Выберите счет для сета {$setNumber}:";
    }

    /**
     * Получить сообщение для подтверждения матча
     */
    public function getMatchConfirmationMessage(Player $player1, Player $player2, array $score, string $format): string
    {
        $message = "📋 Подтвердите результаты матча:\n\n";
        $message .= $this->getPlayersDisplayText($player1, $player2) . "\n";
        $message .= "Счет: " . $this->getMatchScoreDisplayText($score) . "\n";
        $message .= "Формат: " . ($format === 'best_of_5' ? 'До 3 сетов' : 'До 2 сетов');
        
        return $message;
    }
} 