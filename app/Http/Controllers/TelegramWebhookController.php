<?php

namespace App\Http\Controllers;

use Telegram\Bot\Api;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use App\Services\TelegramRegistrationService;
use App\Services\MatchServiceFactory;
use App\Services\TelegramKeyboardService;
use App\Models\Player;
use Illuminate\Support\Facades\Cache;
use Telegram\Bot\Exceptions\TelegramSDKException;

class TelegramWebhookController extends Controller
{
    protected $telegram;
    protected $registrationService;
    protected $keyboardService;

    public function __construct(TelegramRegistrationService $registrationService)
    {
        $this->telegram = new Api(config('services.telegram.bot_token'));
        $this->registrationService = $registrationService;
        $this->keyboardService = new TelegramKeyboardService();
    }

    /**
     * Обработка входящих webhook'ов от Telegram
     */
    public function handleWebhook(Request $request)
    {
        try {
            $update = $this->telegram->getWebhookUpdate();

            Log::info('Получен webhook от Telegram', [
                'update_id' => $update->getUpdateId(),
                'type' => $this->getUpdateType($update)
            ]);

            // Обработка различных типов обновлений
            if ($update->has('message')) {
                $this->handleMessage($update->getMessage());
            } elseif ($update->has('callback_query')) {
                $this->handleCallbackQuery($update->getCallbackQuery());
            }

            return response('OK', Response::HTTP_OK);
        } catch (TelegramSDKException $e) {
            Log::error('Ошибка обработки webhook: ' . $e->getMessage());
            return response('Error', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Обработка входящих сообщений
     */
    protected function handleMessage($message)
    {
        $chatId = $message->getChat()->getId();
        $text = $message->getText();
        $from = $message->getFrom();
        $telegramId = $from->getId();

        Log::info('Получено сообщение', [
            'chat_id' => $chatId,
            'text' => $text,
            'from' => $from ? $from->getUsername() : 'Unknown'
        ]);

        // Обработка команд
        if ($text === '/start') {
            $this->handleStartCommand($chatId, $telegramId, $from->getUsername());
        } elseif ($text === '/cancel') {
            $this->handleCancelCommand($chatId, $telegramId);
        } elseif ($text === '/help') {
            $this->handleHelpCommand($chatId);
        } else {
            // Проверяем, находится ли пользователь в процессе добавления теннисного матча
            $matchState = $this->getMatchState($chatId);
            
            Log::info('Проверка состояния матча', [
                'chat_id' => $chatId,
                'text' => $text,
                'match_state' => $matchState
            ]);
            
            // Проверяем, является ли текст кнопкой основной клавиатуры
            $mainKeyboardButtons = [
                '⚽ Добавить матч',
                '👤 Изменить свои данные',
                '📊 Моя статистика игр',
                '❓ Помощь'
            ];
            
            if (in_array($text, $mainKeyboardButtons)) {
                Log::info('Обнаружена кнопка основной клавиатуры, очищаем состояние матча', [
                    'chat_id' => $chatId,
                    'text' => $text
                ]);
                // Очищаем состояние матча при нажатии кнопок основной клавиатуры
                $this->clearMatchState($chatId);
                $this->handleMainKeyboardButton($chatId, $telegramId, $text);
            } elseif ($matchState) {
                Log::info('Пользователь в состоянии матча, обрабатываем как сообщение матча', [
                    'chat_id' => $chatId,
                    'text' => $text
                ]);
                $this->handleMatchMessage($chatId, $telegramId, $text, $matchState);
            } else {
                Log::info('Пользователь не в состоянии матча, обрабатываем как кнопку основной клавиатуры', [
                    'chat_id' => $chatId,
                    'text' => $text
                ]);
                // Обработка кнопок основной клавиатуры
                $this->handleMainKeyboardButton($chatId, $telegramId, $text);
            }
        }
    }

    /**
     * Обработка callback query (кнопки inline клавиатуры)
     */
    protected function handleCallbackQuery($callbackQuery)
    {
        $chatId = $callbackQuery->getMessage()->getChat()->getId();
        $data = $callbackQuery->getData();
        $from = $callbackQuery->getFrom();
        $telegramId = $from->getId();

        Log::info('Получен callback query', [
            'chat_id' => $chatId,
            'data' => $data,
            'from' => $from ? $from->getUsername() : 'Unknown'
        ]);

        // Обработка выбора пола
        if (strpos($data, 'gender_') === 0) {
            $gender = str_replace('gender_', '', $data);
            $this->handleGenderSelection($chatId, $telegramId, $gender);
        }
        // Обработка пропуска шага
        elseif ($data === 'skip_step') {
            $this->handleSkipStep($chatId, $telegramId);
        }
        // Обработка inline кнопок основной клавиатуры
        elseif ($data === 'add_match') {
            $this->handleAddMatch($chatId, $telegramId);
        }
        elseif ($data === 'edit_profile') {
            $this->handleEditProfile($chatId, $telegramId);
        }
        elseif ($data === 'my_stats') {
            $this->handleMyStats($chatId, $telegramId);
        }
        elseif ($data === 'help') {
            $this->handleHelpCommand($chatId);
        }
        // Обработка кнопок выбора вида спорта
        elseif (strpos($data, 'add_match_') === 0) {
            $sport = str_replace('add_match_', '', $data);
            $this->handleSportSelection($chatId, $telegramId, $sport);
        }
        // Обработка матчей
        elseif ($data === 'search_opponent_telegram') {
            $this->handleSearchOpponentTelegram($chatId, $telegramId);
        }
        elseif ($data === 'search_opponent_phone') {
            $this->handleSearchOpponentPhone($chatId, $telegramId);
        }
        elseif (strpos($data, 'match_format_') === 0) {
            $this->handleMatchFormat($chatId, $telegramId, $data);
        }
        elseif (strpos($data, 'set_score_') === 0) {
            $this->handleSetScore($chatId, $telegramId, $data);
        }
        elseif ($data === 'confirm_match') {
            $this->handleConfirmMatch($chatId, $telegramId);
        }
        elseif ($data === 'cancel_match') {
            $this->handleCancelMatch($chatId, $telegramId);
        }
        // Обработка кнопок редактирования профиля
        elseif (strpos($data, 'edit_field_') === 0) {
            $field = str_replace('edit_field_', '', $data);
            $this->handleEditField($chatId, $telegramId, $field);
        }
        // Обработка выбора пола при редактировании
        elseif (strpos($data, 'edit_gender_') === 0) {
            $gender = str_replace('edit_gender_', '', $data);
            $this->handleEditGenderSelection($chatId, $telegramId, $gender);
        }
        // Обработка отмены редактирования
        elseif ($data === 'cancel_edit') {
            $this->handleCancelEdit($chatId, $telegramId);
        }
        // Обработка кнопок статистики
        elseif (strpos($data, 'stats_sport_') === 0) {
            $sport = str_replace('stats_sport_', '', $data);
            $this->handleStatsSportSelection($chatId, $telegramId, $sport);
        }
        elseif (strpos($data, 'stats_type_') === 0) {
            $parts = explode('_', $data);
            $sport = $parts[2];
            $type = $parts[3];
            $this->handleStatsTypeSelection($chatId, $telegramId, $sport, $type);
        }
        elseif (strpos($data, 'stats_player_') === 0) {
            $parts = explode('_', $data);
            $sport = $parts[2];
            $playerId = $parts[3];
            $this->handleStatsPlayerSelection($chatId, $telegramId, $sport, $playerId);
        }
        // Обработка кнопки "Назад"
        elseif ($data === 'back_to_main') {
            $this->showMainKeyboard($chatId, $telegramId);
        }
        // Обработка навигации для теннисных матчей
        elseif ($data === 'back_to_sports') {
            $this->handleAddMatch($chatId, $telegramId);
        }
        elseif ($data === 'back_to_opponent_search') {
            $this->handleTennisMatch($chatId, $telegramId);
        }
        elseif ($data === 'back_to_match_format') {
            $this->handleOpponentFound($chatId, $telegramId);
        }
        // Обработка навигации для статистики
        elseif ($data === 'back_to_stats_sports') {
            $this->handleMyStats($chatId, $telegramId);
        }

        else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Неизвестное действие'
            ]);
        }

        // Отвечаем на callback query, чтобы убрать "часики" у кнопки
        $this->telegram->answerCallbackQuery([
            'callback_query_id' => $callbackQuery->getId()
        ]);
    }

    /**
     * Получить тип обновления для логирования
     */
    protected function getUpdateType($update): string
    {
        if ($update->has('message')) {
            return 'message';
        } elseif ($update->has('callback_query')) {
            return 'callback_query';
        } elseif ($update->has('inline_query')) {
            return 'inline_query';
        }
        return 'unknown';
    }

    /**
     * Обработка команды /start
     */
    protected function handleStartCommand($chatId, $telegramId, $username)
    {
        $result = $this->registrationService->startRegistration($telegramId, $username);

        if ($result['status'] === 'already_registered') {
            // Для уже зарегистрированных пользователей показываем основную клавиатуру
            $keyboardService = new \App\Services\TelegramKeyboardService();
            $keyboard = $keyboardService->getMainKeyboard();
            
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message'] . "\n\nВыберите действие:",
                'reply_markup' => json_encode($keyboard)
            ]);
        } else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message']
            ]);
            $this->askForFirstName($chatId);
        }
    }

    /**
     * Обработка команды /cancel
     */
    protected function handleCancelCommand($chatId, $telegramId)
    {
        $result = $this->registrationService->cancelRegistration($telegramId);

        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $result['message']
        ]);
    }

    /**
     * Обработка команды /help
     */
    protected function handleHelpCommand($chatId)
    {
        Log::info('Выполняется handleHelpCommand', [
            'chat_id' => $chatId
        ]);
        
        $helpText = "🤖 <b>Спортивная статистика - Помощь</b>\n\n";
        $helpText .= "📝 <b>Доступные команды:</b>\n";
        $helpText .= "/start - Начать регистрацию\n";
        $helpText .= "/cancel - Отменить регистрацию\n";
        $helpText .= "/help - Показать эту справку\n\n";
        $helpText .= "💡 <b>Как использовать:</b>\n";
        $helpText .= "1. Отправьте /start для начала регистрации\n";
        $helpText .= "2. Следуйте инструкциям бота\n";
        $helpText .= "3. Заполните все необходимые данные\n";
        $helpText .= "4. После регистрации вы сможете использовать систему\n\n";
        $helpText .= "❓ Если у вас возникли вопросы, обратитесь к администратору. @t_publix_sup";

        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $helpText,
            'parse_mode' => 'HTML'
        ]);
    }

    /**
     * Обработка шага регистрации
     */
    protected function handleRegistrationStep($chatId, $telegramId, $text)
    {
        $state = $this->registrationService->getRegistrationState($telegramId);

        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Сессия регистрации истекла. Начните заново с команды /start'
            ]);
            return;
        }

        $currentStep = $state['step'];
        $validation = $this->registrationService->validateStepData($currentStep, $text);

        if (!$validation['valid']) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $validation['message']
            ]);
            return;
        }

        // Обновляем данные
        $this->registrationService->updateRegistrationData($telegramId, $currentStep, $text);

        // Переходим к следующему шагу
        $nextStepResult = $this->registrationService->nextStep($telegramId);

        if ($nextStepResult['status'] === 'completed') {
            $this->completeRegistration($chatId, $telegramId);
        } else {
            $this->askCurrentQuestion($chatId, $nextStepResult['next_step']);
        }
    }

    /**
     * Обработка выбора пола
     */
    protected function handleGenderSelection($chatId, $telegramId, $gender)
    {
        $this->registrationService->updateRegistrationData($telegramId, 'gender', $gender);
        $nextStepResult = $this->registrationService->nextStep($telegramId);

        if ($nextStepResult['status'] === 'completed') {
            $this->completeRegistration($chatId, $telegramId);
        } else {
            $this->askCurrentQuestion($chatId, $nextStepResult['next_step']);
        }
    }

    /**
     * Завершение регистрации
     */
    protected function completeRegistration($chatId, $telegramId)
    {
        $result = $this->registrationService->completeRegistration($telegramId);

        if ($result['status'] === 'success') {
            $message = "🎉 <b>Регистрация завершена!</b>\n\n";
            $message .= "Добро пожаловать в систему спортивной статистики!\n";
            $message .= "Теперь вы можете использовать все возможности бота.\n\n";
            $message .= "Выберите действие:";

            // Показываем основную клавиатуру после завершения регистрации
            $keyboardService = new \App\Services\TelegramKeyboardService();
            $keyboard = $keyboardService->getMainKeyboard();

            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard)
            ]);
        } else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка при завершении регистрации: ' . $result['message']
            ]);
        }
    }

    /**
     * Задать текущий вопрос
     */
    protected function askCurrentQuestion($chatId, $step)
    {
        $instruction = $this->registrationService->getStepInstruction($step);
        
        $messageData = [
            'chat_id' => $chatId,
            'text' => $instruction['message'],
            'parse_mode' => 'HTML'
        ];

        // Добавляем клавиатуру из инструкции, если она есть
        if (isset($instruction['keyboard'])) {
            $messageData['reply_markup'] = json_encode([
                'inline_keyboard' => $instruction['keyboard']
            ]);
        }

        $this->telegram->sendMessage($messageData);
    }

    /**
     * Обработка пропуска шага
     */
    protected function handleSkipStep($chatId, $telegramId)
    {
        $result = $this->registrationService->skipStep($telegramId);

        if ($result['status'] === 'error') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message']
            ]);
        } elseif ($result['status'] === 'skipped') {
            // Отправляем сообщение о пропуске
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message']
            ]);

            // Если регистрация завершена
            if ($result['next_step'] === 'complete') {
                $this->completeRegistration($chatId, $telegramId);
            } else {
                // Задаем следующий вопрос
                $this->askCurrentQuestion($chatId, $result['next_step']);
            }
        }
    }

    /**
     * Обработка кнопок основной клавиатуры
     */
    protected function handleMainKeyboardButton($chatId, $telegramId, $text)
    {
        Log::info('=== НАЧАЛО handleMainKeyboardButton ===', [
            'chat_id' => $chatId,
            'telegram_id' => $telegramId,
            'text' => $text
        ]);
        
        // Добавляем логирование для отладки
        Log::info('Обработка кнопки основной клавиатуры', [
            'chat_id' => $chatId,
            'telegram_id' => $telegramId,
            'text' => $text
        ]);

        // Проверяем, находится ли пользователь в процессе регистрации
        $registrationState = $this->registrationService->getRegistrationState($telegramId);
        
        Log::info('Состояние регистрации', [
            'telegram_id' => $telegramId,
            'registration_state' => $registrationState
        ]);
        
        if ($registrationState) {
            // Если пользователь в процессе регистрации, обрабатываем как шаг регистрации
            Log::info('Пользователь в процессе регистрации, обрабатываем как шаг регистрации', [
                'telegram_id' => $telegramId,
                'text' => $text
            ]);
            $this->handleRegistrationStep($chatId, $telegramId, $text);
            return;
        }

        // Проверяем, находится ли пользователь в процессе редактирования профиля
        $playerService = new \App\Services\PlayerService();
        $editState = $playerService->getEditState($telegramId);
        
        // Добавляем логирование для отладки
        Log::info('Проверка состояния редактирования', [
            'telegram_id' => $telegramId,
            'edit_state' => $editState,
            'text' => $text
        ]);
        
        if ($editState && $editState['step'] === 'enter_value') {
            // Если пользователь в процессе редактирования, обрабатываем ввод значения
            Log::info('Обрабатываем ввод значения для редактирования', [
                'telegram_id' => $telegramId,
                'text' => $text
            ]);
            $this->handleEditValueInput($chatId, $telegramId, $text);
            return;
        }

        // Обработка кнопок основной клавиатуры
        Log::info('Обработка кнопки основной клавиатуры', [
            'telegram_id' => $telegramId,
            'text' => $text,
            'button_type' => 'main_keyboard'
        ]);
        
        switch ($text) {
            case '⚽ Добавить матч':
                Log::info('Обрабатываем кнопку "Добавить матч"', [
                    'telegram_id' => $telegramId
                ]);
                $this->handleAddMatch($chatId, $telegramId);
                break;
            case '👤 Изменить свои данные':
                Log::info('Обрабатываем кнопку "Изменить свои данные"', [
                    'telegram_id' => $telegramId
                ]);
                $this->handleEditProfile($chatId, $telegramId);
                break;
            case '📊 Моя статистика игр':
                Log::info('Обрабатываем кнопку "Моя статистика игр"', [
                    'telegram_id' => $telegramId
                ]);
                $this->handleMyStats($chatId, $telegramId);
                break;
            case '❓ Помощь':
                Log::info('Обрабатываем кнопку "Помощь"', [
                    'telegram_id' => $telegramId
                ]);
                $this->handleHelpCommand($chatId);
                break;
            default:
                Log::info('Неизвестная команда', [
                    'telegram_id' => $telegramId,
                    'text' => $text
                ]);
                $this->telegram->sendMessage([
                    'chat_id' => $chatId,
                    'text' => 'Неизвестная команда. Используйте кнопки клавиатуры или команду /help для получения справки.'
                ]);
                break;
        }
    }

    /**
     * Обработка кнопки "Добавить матч"
     */
    protected function handleAddMatch($chatId, $telegramId)
    {
        Log::info('Выполняется handleAddMatch', [
            'chat_id' => $chatId,
            'telegram_id' => $telegramId
        ]);
        
        $keyboardService = new \App\Services\TelegramKeyboardService();
        $keyboard = $keyboardService->getAddMatchKeyboard();
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => '🏟️ Выберите вид спорта для добавления матча:',
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Обработка кнопки "Изменить свои данные"
     */
    protected function handleEditProfile($chatId, $telegramId)
    {
        Log::info('Выполняется handleEditProfile', [
            'chat_id' => $chatId,
            'telegram_id' => $telegramId
        ]);
        
        $playerService = new \App\Services\PlayerService();
        
        // Проверяем, зарегистрирован ли пользователь
        if (!$playerService->isRegisteredUser($telegramId)) {
            Log::info('Пользователь не зарегистрирован', [
                'telegram_id' => $telegramId
            ]);
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Вы не зарегистрированы в системе. Сначала пройдите регистрацию с помощью команды /start'
            ]);
            return;
        }
        
        // Начинаем процесс редактирования
        $result = $playerService->startEditProfile($telegramId);
        
        Log::info('Результат startEditProfile', [
            'telegram_id' => $telegramId,
            'result' => $result
        ]);
        
        if ($result['status'] === 'error') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message']
            ]);
            return;
        }
        
        // Показываем клавиатуру выбора поля для редактирования
        $instruction = $playerService->getEditStepInstruction('select_field');
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $instruction['message'],
            'reply_markup' => json_encode([
                'inline_keyboard' => $instruction['keyboard']
            ])
        ]);
    }

    /**
     * Обработка кнопки "Моя статистика игр"
     */
    protected function handleMyStats($chatId, $telegramId)
    {
        Log::info('Выполняется handleMyStats', [
            'chat_id' => $chatId,
            'telegram_id' => $telegramId
        ]);
        
        // Показываем выбор вида спорта для статистики
        $supportedSports = \App\Services\StatisticServiceFactory::getSupportedSports();
        
        $keyboard = [];
        foreach ($supportedSports as $sport => $name) {
            $keyboard[] = [['text' => $name, 'callback_data' => "stats_sport_{$sport}"]];
        }
        $keyboard[] = [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']];
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => '📊 Выберите вид спорта для просмотра статистики:',
            'reply_markup' => json_encode([
                'inline_keyboard' => $keyboard
            ])
        ]);
    }

    /**
     * Обработка выбора вида спорта
     */
    protected function handleSportSelection($chatId, $telegramId, $sport)
    {
        try {
            $matchService = MatchServiceFactory::create($sport);
            $this->handleMatch($chatId, $telegramId, $sport, $matchService);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Неподдерживаемый вид спорта: {$sport}"
            ]);
        }
    }

    /**
     * Обработка редактирования поля профиля
     */
    protected function handleEditField($chatId, $telegramId, $field)
    {
        // Убираем префикс edit_field_ если он есть
        $field = str_replace('edit_field_', '', $field);
        
        Log::info('Начало обработки редактирования поля', [
            'telegram_id' => $telegramId,
            'field' => $field
        ]);
        
        $playerService = new \App\Services\PlayerService();
        
        // Начинаем процесс редактирования
        $result = $playerService->startEditProfile($telegramId);
        
        Log::info('Результат начала редактирования', [
            'telegram_id' => $telegramId,
            'result' => $result
        ]);
        
        if ($result['status'] === 'error') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $result['message']
            ]);
            return;
        }
        
        // Устанавливаем выбранное поле
        $playerService->updateEditData($telegramId, 'selected_field', $field);
        
        // Переходим к вводу значения
        $nextStepResult = $playerService->nextEditStep($telegramId);
        
        Log::info('Результат перехода к следующему шагу', [
            'telegram_id' => $telegramId,
            'next_step_result' => $nextStepResult
        ]);
        
        if ($nextStepResult['status'] === 'field_selected') {
            // Показываем инструкцию для ввода значения
            $instruction = $playerService->getEditStepInstruction('enter_value', $field);
            
            $messageData = [
                'chat_id' => $chatId,
                'text' => $instruction['message'],
                'parse_mode' => 'HTML'
            ];
            
            // Добавляем клавиатуру, если она есть
            if (isset($instruction['keyboard'])) {
                $messageData['reply_markup'] = json_encode([
                    'inline_keyboard' => $instruction['keyboard']
                ]);
            }
            
            $this->telegram->sendMessage($messageData);
        } else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка при переходе к редактированию поля.'
            ]);
        }
    }

    /**
     * Обработка ввода значения для редактирования
     */
    protected function handleEditValueInput($chatId, $telegramId, $text)
    {
        Log::info('Начало обработки ввода значения для редактирования', [
            'telegram_id' => $telegramId,
            'text' => $text
        ]);
        
        $playerService = new \App\Services\PlayerService();
        $editState = $playerService->getEditState($telegramId);
        
        Log::info('Состояние редактирования', [
            'telegram_id' => $telegramId,
            'edit_state' => $editState
        ]);
        
        if (!$editState) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Сессия редактирования истекла. Начните заново.'
            ]);
            return;
        }
        
        $selectedField = $editState['data']['selected_field'] ?? null;
        
        Log::info('Выбранное поле для редактирования', [
            'telegram_id' => $telegramId,
            'selected_field' => $selectedField
        ]);
        
        if (!$selectedField) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: поле для редактирования не выбрано.'
            ]);
            return;
        }
        
        // Валидируем введенное значение
        $validation = $playerService->validateEditData($selectedField, $text);
        
        if (!$validation['valid']) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $validation['message']
            ]);
            return;
        }
        
        // Сохраняем новое значение
        $playerService->updateEditData($telegramId, $selectedField, $text);
        
        // Завершаем редактирование
        $result = $playerService->completeEditProfile($telegramId);
        
        if ($result['status'] === 'success') {
            // Названия полей для пользователя
            $fieldNames = [
                'first_name' => 'имя',
                'last_name' => 'фамилию',
                'nickname' => 'псевдоним',
                'birth_date' => 'дату рождения',
                'gender' => 'пол',
                'phone' => 'номер телефона',
                'email' => 'email',
                'bio' => 'информацию о себе'
            ];
            
            $fieldName = $fieldNames[$selectedField] ?? $selectedField;
            
            $message = "✅ <b>Профиль успешно обновлен!</b>\n\n";
            $message .= "Поле \"{$fieldName}\" изменено на: {$text}\n\n";
            $message .= "Выберите следующее действие:";
            
            // Показываем основную клавиатуру
            $keyboardService = new \App\Services\TelegramKeyboardService();
            $keyboard = $keyboardService->getMainKeyboard();
            
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard)
            ]);
        } else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка при обновлении профиля: ' . $result['message']
            ]);
        }
    }

    /**
     * Обработка выбора пола при редактировании
     */
    protected function handleEditGenderSelection($chatId, $telegramId, $gender)
    {
        $playerService = new \App\Services\PlayerService();
        $editState = $playerService->getEditState($telegramId);
        
        if (!$editState) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Сессия редактирования истекла. Начните заново.'
            ]);
            return;
        }
        
        // Сохраняем выбранный пол
        $playerService->updateEditData($telegramId, 'gender', $gender);
        
        // Завершаем редактирование
        $result = $playerService->completeEditProfile($telegramId);
        
        if ($result['status'] === 'success') {
            $genderNames = [
                'male' => 'мужской',
                'female' => 'женский',
                'other' => 'другое'
            ];
            
            $genderName = $genderNames[$gender] ?? $gender;
            
            $message = "✅ <b>Профиль успешно обновлен!</b>\n\n";
            $message .= "Пол изменен на: {$genderName}\n\n";
            $message .= "Выберите следующее действие:";
            
            // Показываем основную клавиатуру
            $keyboardService = new \App\Services\TelegramKeyboardService();
            $keyboard = $keyboardService->getMainKeyboard();
            
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard)
            ]);
        } else {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка при обновлении профиля: ' . $result['message']
            ]);
        }
    }

    /**
     * Обработка отмены редактирования
     */
    protected function handleCancelEdit($chatId, $telegramId)
    {
        $playerService = new \App\Services\PlayerService();
        $result = $playerService->cancelEditProfile($telegramId);
        
        $message = "❌ Редактирование отменено.\n\n";
        $message .= "Выберите действие:";
        
        // Показываем основную клавиатуру
        $keyboardService = new \App\Services\TelegramKeyboardService();
        $keyboard = $keyboardService->getMainKeyboard();
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Показать основную клавиатуру
     */
    protected function showMainKeyboard($chatId, $telegramId)
    {
        $keyboardService = new \App\Services\TelegramKeyboardService();
        $keyboard = $keyboardService->getMainKeyboard();
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => 'Выберите действие:',
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Задать вопрос об имени
     */
    protected function askForFirstName($chatId)
    {
        $instruction = $this->registrationService->getStepInstruction('first_name');
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $instruction['message'],
            'parse_mode' => 'HTML'
        ]);
    }

    // ==================== УНИВЕРСАЛЬНЫЕ МЕТОДЫ ДЛЯ МАТЧЕЙ ====================

    /**
     * Обработка выбора вида спорта для матча
     */
    protected function handleMatch($chatId, $telegramId, $sport, $matchService)
    {
        $this->setMatchState($chatId, [
            'step' => 'opponent_search',
            'sport' => $sport
        ]);

        $keyboard = $matchService->getOpponentSearchKeyboard();
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => 'Выберите способ поиска соперника:',
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Обработка поиска по Telegram ID
     */
    protected function handleSearchOpponentTelegram($chatId, $telegramId)
    {
        $state = $this->getMatchState($chatId);
        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: сессия матча не найдена. Начните заново.'
            ]);
            return;
        }

        $state['step'] = 'waiting_telegram_id';
        $state['search_type'] = 'telegram';
        $this->setMatchState($chatId, $state);

        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => 'Введите Telegram ID соперника (например: 123456789):'
        ]);
    }

    /**
     * Обработка поиска по номеру телефона
     */
    protected function handleSearchOpponentPhone($chatId, $telegramId)
    {
        $state = $this->getMatchState($chatId);
        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: сессия матча не найдена. Начните заново.'
            ]);
            return;
        }

        $state['step'] = 'waiting_phone';
        $state['search_type'] = 'phone';
        $this->setMatchState($chatId, $state);

        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => 'Введите номер телефона соперника в формате +79999999999:'
        ]);
    }

    /**
     * Обработка выбора формата матча
     */
    protected function handleMatchFormat($chatId, $telegramId, $callbackData)
    {
        $state = $this->getMatchState($chatId);
        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: сессия матча не найдена. Начните заново.'
            ]);
            return;
        }

        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        $format = $callbackData === 'match_format_best_of_5' ? 'best_of_5' : 'best_of_3';
        $state['format'] = $format;
        $state['step'] = 'selecting_score';
        $state['current_round'] = 1;
        $state['score'] = [];
        
        $this->setMatchState($chatId, $state);

        $player1 = Player::find($state['player1_id']);
        $player2 = Player::find($state['player2_id']);
        
        $message = $matchService->getPlayersDisplayText($player1, $player2) . "\n\n";
        $message .= $matchService->getScoreInputMessage($state['current_round']);
        
        $keyboard = $matchService->getScoreInputKeyboard($state['current_round']);
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Обработка выбора счета
     */
    protected function handleSetScore($chatId, $telegramId, $callbackData)
    {
        $state = $this->getMatchState($chatId);
        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: сессия матча не найдена. Начните заново.'
            ]);
            return;
        }

        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }
        
        // Парсим callback_data: set_score_1_6_4 или set_score_1_7_6_4
        $parts = explode('_', $callbackData);
        $roundNumber = (int)$parts[2];
        $player1Score = (int)$parts[3];
        $player2Score = (int)$parts[4];
        $tiebreakScore = $parts[5] ?? null;

        // Сохраняем счет раунда
        $roundScore = [
            'player1_score' => $player1Score,
            'player2_score' => $player2Score
        ];
        
        if ($tiebreakScore !== null) {
            $roundScore['tiebreak_score'] = (int)$tiebreakScore;
        }

        $state['score'][] = $roundScore;
        
        // Проверяем, нужно ли добавить еще раунд
        $player1Rounds = 0;
        $player2Rounds = 0;
        foreach ($state['score'] as $round) {
            if ($round['player1_score'] > $round['player2_score']) {
                $player1Rounds++;
            } else {
                $player2Rounds++;
            }
        }

        $roundsToWin = $state['format'] === 'best_of_5' ? 3 : 2;
        $maxRounds = $state['format'] === 'best_of_5' ? 5 : 3;

        if ($player1Rounds >= $roundsToWin || $player2Rounds >= $roundsToWin || count($state['score']) >= $maxRounds) {
            // Матч завершен, показываем подтверждение
            $this->showMatchConfirmation($chatId, $telegramId, $state);
        } else {
            // Продолжаем со следующим раундом
            $state['current_round']++;
            $this->setMatchState($chatId, $state);
            
            $player1 = Player::find($state['player1_id']);
            $player2 = Player::find($state['player2_id']);
            
            $message = $matchService->getPlayersDisplayText($player1, $player2) . "\n\n";
            $message .= "Текущий счет: " . $matchService->getMatchScoreDisplayText($state['score']) . "\n\n";
            $message .= $matchService->getScoreInputMessage($state['current_round']);
            
            $keyboard = $matchService->getScoreInputKeyboard($state['current_round']);
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'reply_markup' => json_encode($keyboard)
            ]);
        }
    }

    /**
     * Показать подтверждение матча
     */
    protected function showMatchConfirmation($chatId, $telegramId, $state)
    {
        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        $player1 = Player::find($state['player1_id']);
        $player2 = Player::find($state['player2_id']);
        
        $message = $matchService->getMatchConfirmationMessage($player1, $player2, $state['score'], $state['format']);
        
        $state['step'] = 'confirmation';
        $this->setMatchState($chatId, $state);
        
        $keyboard = $this->keyboardService->getMatchConfirmationKeyboard();
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Обработка подтверждения матча
     */
    protected function handleConfirmMatch($chatId, $telegramId)
    {
        $state = $this->getMatchState($chatId);
        
        if (!$state || !isset($state['score']) || !isset($state['player1_id']) || !isset($state['player2_id'])) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: данные матча не найдены. Начните заново.'
            ]);
            return;
        }

        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        try {
            // Валидируем счет
            $errors = $matchService->validateScore($state['score'], $state['format']);
            
            if (!empty($errors)) {
                $errorMessage = "Ошибки в счете:\n" . implode("\n", $errors);
                $this->telegram->sendMessage([
                    'chat_id' => $chatId,
                    'text' => $errorMessage
                ]);
                return;
            }

            // Создаем матч
            $match = $matchService->createMatch(
                $state['player1_id'],
                $state['player2_id'],
                $state['score']
            );

            $player1 = Player::find($state['player1_id']);
            $player2 = Player::find($state['player2_id']);
            $winner = $match->winner;

            $message = "✅ Матч успешно добавлен!\n\n";
            $message .= $matchService->getPlayersDisplayText($player1, $player2) . "\n";
            $message .= "Счет: " . $matchService->getMatchScoreDisplayText($state['score']) . "\n";
            $message .= "Победитель: {$winner->full_name}\n\n";
            $message .= "Выберите следующее действие:";

            $this->clearMatchState($chatId);
            
            // Показываем основную клавиатуру
            $keyboard = $this->keyboardService->getMainKeyboard();
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'reply_markup' => json_encode($keyboard)
            ]);

        } catch (\Exception $e) {
            Log::error('Error creating match: ' . $e->getMessage());
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Произошла ошибка при сохранении матча. Попробуйте еще раз.'
            ]);
        }
    }

    /**
     * Обработка отмены матча
     */
    protected function handleCancelMatch($chatId, $telegramId)
    {
        $this->clearMatchState($chatId);
        
        $message = "❌ Добавление матча отменено.\n\n";
        $message .= "Выберите действие:";
        
        // Показываем основную клавиатуру
        $keyboard = $this->keyboardService->getMainKeyboard();
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Обработка текстовых сообщений для матчей
     */
    protected function handleMatchMessage($chatId, $telegramId, $text, $state)
    {
        // Проверяем команду отмены
        if (strtolower($text) === 'отмена' || strtolower($text) === 'cancel' || $text === '❌ Отмена') {
            Log::info('Пользователь отменяет матч', [
                'chat_id' => $chatId,
                'telegram_id' => $telegramId
            ]);
            $this->handleCancelMatch($chatId, $telegramId);
            return;
        }
        
        switch ($state['step']) {
            case 'waiting_telegram_id':
                $this->handleTelegramIdInput($chatId, $telegramId, $text, $state);
                break;
            case 'waiting_phone':
                $this->handlePhoneInput($chatId, $telegramId, $text, $state);
                break;
            default:
                Log::info('Неизвестный шаг матча', [
                    'chat_id' => $chatId,
                    'step' => $state['step'],
                    'text' => $text
                ]);
                $this->telegram->sendMessage([
                    'chat_id' => $chatId,
                    'text' => 'Неизвестное действие. Напишите "Отмена" для выхода из добавления матча.'
                ]);
                break;
        }
    }

    /**
     * Обработка ввода Telegram ID
     */
    protected function handleTelegramIdInput($chatId, $telegramId, $text, $state)
    {
        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        $player = $matchService->findPlayerByTelegramId($text);
        
        if (!$player) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Игрок с таким Telegram ID не найден. Попробуйте еще раз или выберите другой способ поиска.'
            ]);
            return;
        }

        // Находим текущего пользователя (player1)
        $currentPlayer = $matchService->findPlayerByTelegramId($telegramId);
        if (!$currentPlayer) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: ваш профиль не найден. Пожалуйста, зарегистрируйтесь.'
            ]);
            return;
        }

        // Проверяем, что игрок не играет сам с собой
        if ($currentPlayer->id === $player->id) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Вы не можете играть сами с собой. Выберите другого соперника.'
            ]);
            return;
        }

        $state['player1_id'] = $currentPlayer->id;
        $state['player2_id'] = $player->id;
        $this->setMatchState($chatId, $state);

        $this->handleOpponentFound($chatId, $telegramId);
    }

    /**
     * Обработка ввода номера телефона
     */
    protected function handlePhoneInput($chatId, $telegramId, $text, $state)
    {
        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        $player = $matchService->findPlayerByPhone($text);
        
        if (!$player) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Игрок с таким номером телефона не найден. Попробуйте еще раз или выберите другой способ поиска.'
            ]);
            return;
        }

        // Находим текущего пользователя (player1)
        $currentPlayer = $matchService->findPlayerByTelegramId($telegramId);
        if (!$currentPlayer) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: ваш профиль не найден. Пожалуйста, зарегистрируйтесь.'
            ]);
            return;
        }

        // Проверяем, что игрок не играет сам с собой
        if ($currentPlayer->id === $player->id) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Вы не можете играть сами с собой. Выберите другого соперника.'
            ]);
            return;
        }

        $state['player1_id'] = $currentPlayer->id;
        $state['player2_id'] = $player->id;
        $this->setMatchState($chatId, $state);

        $this->handleOpponentFound($chatId, $telegramId);
    }

    /**
     * Обработка найденного соперника
     */
    protected function handleOpponentFound($chatId, $telegramId)
    {
        $state = $this->getMatchState($chatId);
        if (!$state) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: сессия матча не найдена. Начните заново.'
            ]);
            return;
        }

        try {
            $matchService = MatchServiceFactory::create($state['sport']);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'Ошибка: неподдерживаемый вид спорта.'
            ]);
            return;
        }

        $keyboard = $matchService->getMatchFormatKeyboard();
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $matchService->getMatchFormatMessage(),
            'reply_markup' => json_encode($keyboard)
        ]);
    }

    /**
     * Установить состояние матча
     */
    protected function setMatchState($chatId, array $state): void
    {
        Cache::put("match_state_{$chatId}", $state, 3600); // 1 час
    }

    /**
     * Получить состояние матча
     */
    protected function getMatchState($chatId): ?array
    {
        return Cache::get("match_state_{$chatId}");
    }

    /**
     * Очистить состояние матча
     */
    protected function clearMatchState($chatId): void
    {
        Cache::forget("match_state_{$chatId}");
    }

    /**
     * Обработка выбора вида спорта для статистики
     */
    protected function handleStatsSportSelection($chatId, $telegramId, $sport)
    {
        try {
            $statisticService = \App\Services\StatisticServiceFactory::create($sport);
            $matchService = MatchServiceFactory::create($sport);
            
            $keyboard = [
                [
                    ['text' => '👤 Моя статистика', 'callback_data' => "stats_type_{$sport}_personal"],
                    ['text' => '🏆 Топ игроков', 'callback_data' => "stats_type_{$sport}_top"]
                ],
                [
                    ['text' => '📊 Общая статистика', 'callback_data' => "stats_type_{$sport}_general"]
                ],
                [
                    ['text' => '🔙 Назад', 'callback_data' => 'back_to_main']
                ]
            ];
            
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => "📊 Статистика {$statisticService->getSportEmoji()} {$statisticService->getSportName()}\n\nВыберите тип статистики:",
                'reply_markup' => json_encode([
                    'inline_keyboard' => $keyboard
                ])
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Неподдерживаемый вид спорта: {$sport}"
            ]);
        }
    }

    /**
     * Обработка выбора типа статистики
     */
    protected function handleStatsTypeSelection($chatId, $telegramId, $sport, $type)
    {
        try {
            $statisticService = \App\Services\StatisticServiceFactory::create($sport);
            
            switch ($type) {
                case 'personal':
                    $this->showPersonalStats($chatId, $telegramId, $sport, $statisticService);
                    break;
                case 'top':
                    $this->showTopPlayers($chatId, $telegramId, $sport, $statisticService);
                    break;
                case 'general':
                    $this->showGeneralStats($chatId, $telegramId, $sport, $statisticService);
                    break;
                default:
                    $this->telegram->sendMessage([
                        'chat_id' => $chatId,
                        'text' => '❌ Неизвестный тип статистики'
                    ]);
            }
        } catch (\InvalidArgumentException $e) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Неподдерживаемый вид спорта: {$sport}"
            ]);
        }
    }

    /**
     * Показать личную статистику игрока
     */
    protected function showPersonalStats($chatId, $telegramId, $sport, $statisticService)
    {
        $player = Player::where('telegram_id', $telegramId)->first();
        
        if (!$player) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Вы не зарегистрированы в системе. Сначала пройдите регистрацию.',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                    ]
                ])
            ]);
            return;
        }
        
        //пока все в разработке кроме тенниса
        if ($sport !== 'tennis') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Статистика для этого вида спорта находится в разработке.',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🔙 Назад', 'callback_data' => "back_to_stats_sport_{$sport}"]]
                    ]
                ])
            ]);
            return;
        }

        $stats = $statisticService->getDetailedPlayerStatistics($player->id);
        
        $text = "📊 Ваша статистика {$statisticService->getSportEmoji()} {$statisticService->getSportName()}\n\n";
        $text .= "👤 Игрок: {$player->full_name}\n";
        $text .= "📈 Всего матчей: {$stats['basic_stats']['total_matches']}\n";
        $text .= "✅ Победы: {$stats['basic_stats']['wins']}\n";
        $text .= "❌ Поражения: {$stats['basic_stats']['losses']}\n";
        $text .= "📊 Процент побед: {$stats['basic_stats']['win_rate']}%\n\n";
        
        if ($sport === 'tennis') {
            $text .= "🎾 Сеты: {$stats['sets_won']} выиграно / {$stats['sets_lost']} проиграно\n";
            $text .= "🎯 Геймы: {$stats['games_won']} выиграно / {$stats['games_lost']} проиграно\n\n";
        }
        
        $text .= "🔄 Последние матчи:\n";
        if ($stats['basic_stats']['recent_matches']->count() > 0) {
            foreach ($stats['basic_stats']['recent_matches']->take(3) as $match) {
                $opponent = $match->player1_id === $player->id ? $match->player2 : $match->player1;
                $result = $match->winner_id === $player->id ? '✅' : '❌';
                $opponentName = $opponent ? $opponent->full_name : 'Неизвестный игрок';
                $text .= "{$result} vs {$opponentName} ({$match->match_date->format('d.m.Y')})\n";
            }
        } else {
            $text .= "Нет сыгранных матчей\n";
        }
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                ]
            ])
        ]);
    }

    /**
     * Показать топ игроков
     */
    protected function showTopPlayers($chatId, $telegramId, $sport, $statisticService)
    {
        //пока все в разработке кроме тенниса
        if ($sport !== 'tennis') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Статистика для этого вида спорта находится в разработке.',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🔙 Назад', 'callback_data' => "back_to_stats_sport_{$sport}"]]
                    ]
                ])
            ]);
            return;
        }

        $topByMatches = $statisticService->getTopPlayersByMatches(5);
        $topByWinRate = $statisticService->getTopPlayersByWinRate(5);
        
        $text = "🏆 Топ игроков {$statisticService->getSportEmoji()} {$statisticService->getSportName()}\n\n";
        
        $text .= "📊 По количеству матчей:\n";
        if ($topByMatches->count() > 0) {
            foreach ($topByMatches as $index => $player) {
                $playerModel = Player::find($player['player_id']);
                $name = $playerModel ? $playerModel->full_name : 'Неизвестный игрок';
                $text .= ($index + 1) . ". {$name} - {$player['matches_count']} матчей\n";
            }
        } else {
            $text .= "Нет данных\n";
        }
        
        $text .= "\n📈 По проценту побед:\n";
        if ($topByWinRate->count() > 0) {
            foreach ($topByWinRate as $index => $player) {
                $playerModel = Player::find($player['player_id']);
                $name = $playerModel ? $playerModel->full_name : 'Неизвестный игрок';
                $text .= ($index + 1) . ". {$name} - {$player['win_rate']}% ({$player['matches_count']} матчей)\n";
            }
        } else {
            $text .= "Нет данных\n";
        }
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                ]
            ])
        ]);
    }

    /**
     * Показать общую статистику
     */
    protected function showGeneralStats($chatId, $telegramId, $sport, $statisticService)
    {
        //пока все в разработке кроме тенниса
        if ($sport !== 'tennis') {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Статистика для этого вида спорта находится в разработке.',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                    ]
                ])
            ]);
            return;
        }

        $stats = \App\Services\StatisticService::getSportsStatistics();
        $sportStats = $stats[$sport] ?? null;
        
        if (!$sportStats) {
            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Статистика недоступна',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                    ]
                ])
            ]);
            return;
        }
        
        $text = "📊 Общая статистика {$statisticService->getSportEmoji()} {$statisticService->getSportName()}\n\n";
        $text .= "🎮 Всего матчей: {$sportStats['total_matches']}\n";
        $text .= "👥 Уникальных игроков: {$sportStats['total_players']}\n";
        
        if (isset($sportStats['recent_activity']['last_match_date'])) {
            $lastMatchDate = \Carbon\Carbon::parse($sportStats['recent_activity']['last_match_date'])->format('d.m.Y H:i');
            $text .= "🕐 Последний матч: {$lastMatchDate}\n";
        }
        
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                ]
            ])
        ]);
    }

    /**
     * Обработка выбора игрока для просмотра статистики
     */
    protected function handleStatsPlayerSelection($chatId, $telegramId, $sport, $playerId)
    {
        // Этот метод можно использовать для показа статистики конкретного игрока
        // Пока что просто показываем сообщение
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => '👤 Функция просмотра статистики конкретного игрока будет добавлена позже.',
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']]
                ]
            ])
        ]);
    }
}
