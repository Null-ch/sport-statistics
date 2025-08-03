<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\StatisticController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Telegram Webhook Routes
Route::prefix('telegram')->name('telegram.')->group(function () {
    // Основной webhook для получения обновлений от Telegram
    Route::post('/webhook', [TelegramWebhookController::class, 'handleWebhook'])->name('webhook');
});

// Statistics Routes
Route::prefix('statistics')->name('statistics.')->group(function () {
    // Общая статистика по всем видам спорта
    Route::get('/sports', [StatisticController::class, 'getSportsStatistics'])->name('sports');
    
    // Статистика для конкретного вида спорта
    Route::prefix('{sport}')->group(function () {
        // Топ игроков по виду спорта
        Route::get('/top-players', [StatisticController::class, 'getTopPlayers'])->name('top-players');
        
        // Статистика конкретного игрока
        Route::get('/player/{playerId}', [StatisticController::class, 'getPlayerStatistics'])->name('player');
    });
}); 