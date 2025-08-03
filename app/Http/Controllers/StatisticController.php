<?php

namespace App\Http\Controllers;

use App\Services\StatisticServiceFactory;
use App\Services\MatchServiceFactory;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class StatisticController extends Controller
{
    /**
     * Показать страницу выбора вида спорта для статистики
     */
    public function index(): View
    {
        $supportedSports = StatisticServiceFactory::getSupportedSports();
        $sportsStatistics = StatisticService::getSportsStatistics();
        
        return view('statistics.index', compact('supportedSports', 'sportsStatistics'));
    }

    /**
     * Показать статистику для конкретного вида спорта
     */
    public function showSport(string $sport): View
    {
        try {
            $statisticService = StatisticServiceFactory::create($sport);
            $matchService = MatchServiceFactory::create($sport);
            
            $topPlayersByMatches = $statisticService->getTopPlayersByMatches(10);
            $topPlayersByWinRate = $statisticService->getTopPlayersByWinRate(10);
            
            // Получаем данные игроков для отображения имен
            $playerIds = $topPlayersByMatches->pluck('player_id')
                ->merge($topPlayersByWinRate->pluck('player_id'))
                ->unique();
            
            $players = Player::whereIn('id', $playerIds)->get()->keyBy('id');
            
            return view('statistics.sport', compact(
                'sport',
                'statisticService',
                'matchService',
                'topPlayersByMatches',
                'topPlayersByWinRate',
                'players'
            ));
        } catch (\InvalidArgumentException $e) {
            abort(404, 'Вид спорта не найден');
        }
    }

    /**
     * Показать статистику конкретного игрока
     */
    public function showPlayer(string $sport, int $playerId): View
    {
        try {
            $statisticService = StatisticServiceFactory::create($sport);
            $matchService = MatchServiceFactory::create($sport);
            
            $player = Player::findOrFail($playerId);
            $detailedStats = $statisticService->getDetailedPlayerStatistics($playerId);
            
            return view('statistics.player', compact(
                'sport',
                'statisticService',
                'matchService',
                'player',
                'detailedStats'
            ));
        } catch (\InvalidArgumentException $e) {
            abort(404, 'Вид спорта не найден');
        }
    }

    /**
     * API: Получить статистику игрока в JSON формате
     */
    public function getPlayerStatistics(string $sport, int $playerId): JsonResponse
    {
        try {
            $statisticService = StatisticServiceFactory::create($sport);
            $player = Player::findOrFail($playerId);
            
            $statistics = $statisticService->getDetailedPlayerStatistics($playerId);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'player' => $player,
                    'statistics' => $statistics,
                    'sport' => $sport,
                    'sport_name' => $statisticService->getSportName(),
                    'sport_emoji' => $statisticService->getSportEmoji(),
                ]
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Неподдерживаемый вид спорта'
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении статистики'
            ], 500);
        }
    }

    /**
     * API: Получить топ игроков по виду спорта
     */
    public function getTopPlayers(string $sport, Request $request): JsonResponse
    {
        try {
            $statisticService = StatisticServiceFactory::create($sport);
            $type = $request->get('type', 'matches'); // matches или win_rate
            $limit = min((int) $request->get('limit', 10), 50); // Максимум 50
            
            $topPlayers = $type === 'win_rate' 
                ? $statisticService->getTopPlayersByWinRate($limit)
                : $statisticService->getTopPlayersByMatches($limit);
            
            // Получаем данные игроков
            $playerIds = $topPlayers->pluck('player_id');
            $players = Player::whereIn('id', $playerIds)->get()->keyBy('id');
            
            $result = $topPlayers->map(function ($item) use ($players) {
                $player = $players->get($item['player_id']);
                return [
                    'player_id' => $item['player_id'],
                    'player_name' => $player ? $player->full_name : 'Неизвестный игрок',
                    'matches_count' => $item['matches_count'],
                    'wins_count' => $item['wins_count'],
                    'win_rate' => $item['win_rate'],
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => [
                    'sport' => $sport,
                    'sport_name' => $statisticService->getSportName(),
                    'sport_emoji' => $statisticService->getSportEmoji(),
                    'type' => $type,
                    'players' => $result
                ]
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Неподдерживаемый вид спорта'
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении топ игроков'
            ], 500);
        }
    }

    /**
     * API: Получить общую статистику по всем видам спорта
     */
    public function getSportsStatistics(): JsonResponse
    {
        try {
            $statistics = StatisticService::getSportsStatistics();
            $supportedSports = StatisticServiceFactory::getSupportedSports();
            
            $result = [];
            foreach ($statistics as $sport => $data) {
                $result[$sport] = [
                    'name' => $supportedSports[$sport] ?? $sport,
                    'total_matches' => $data['total_matches'],
                    'total_players' => $data['total_players'],
                    'recent_activity' => $data['recent_activity'],
                ];
            }
            
            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении статистики'
            ], 500);
        }
    }
} 