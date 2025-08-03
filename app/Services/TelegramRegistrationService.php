<?php

namespace App\Services;

use Validator;
use App\Models\Player;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TelegramRegistrationService
{
    const CACHE_PREFIX = 'telegram_registration_';
    const CACHE_TTL = 3600; // 1 час

    /**
     * Начать процесс регистрации
     */
    public function startRegistration(int $telegramId, string $username = null): array
    {
        $cacheKey = $this->getCacheKey($telegramId);

        $existingPlayer = Player::where('telegram_id', $telegramId)->first();
        if ($existingPlayer) {
            return [
                'status' => 'already_registered',
                'message' => 'Вы уже зарегистрированы в системе!',
                'player' => $existingPlayer
            ];
        }

        $registrationData = [
            'step' => 'first_name',
            'data' => [
                'telegram_id' => $telegramId,
                'username' => $username,
            ]
        ];

        Cache::put($cacheKey, $registrationData, self::CACHE_TTL);

        return [
            'status' => 'started',
            'message' => 'Добро пожаловать! Давайте зарегистрируем вас в системе спортивной статистики.',
            'next_step' => 'first_name'
        ];
    }

    /**
     * Получить текущее состояние регистрации
     */
    public function getRegistrationState(int $telegramId): ?array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        return Cache::get($cacheKey);
    }


    public function updateRegistrationData(int $telegramId, string $field, $value): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $registrationData = Cache::get($cacheKey);

        if (!$registrationData) {
            return [
                'status' => 'error',
                'message' => 'Сессия регистрации истекла. Начните заново с команды /start'
            ];
        }

        if ($field === 'birth_date' && $value) {
            $date = \DateTime::createFromFormat('d.m.Y', $value);
            if ($date) {
                $value = $date->format('Y-m-d');
            }
        }

        $registrationData['data'][$field] = $value;
        Cache::put($cacheKey, $registrationData, self::CACHE_TTL);

        return [
            'status' => 'updated',
            'data' => $registrationData
        ];
    }

    public function nextStep(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $registrationData = Cache::get($cacheKey);

        if (!$registrationData) {
            return [
                'status' => 'error',
                'message' => 'Сессия регистрации истекла. Начните заново с команды /start'
            ];
        }

        $steps = [
            'first_name' => 'last_name',
            'last_name' => 'nickname',
            'nickname' => 'birth_date',
            'birth_date' => 'gender',
            'gender' => 'phone',
            'phone' => 'email',
            'email' => 'bio',
            'bio' => 'complete'
        ];

        $currentStep = $registrationData['step'];
        $nextStep = $steps[$currentStep] ?? 'complete';

        $registrationData['step'] = $nextStep;
        Cache::put($cacheKey, $registrationData, self::CACHE_TTL);

        if ($nextStep === 'complete') {
            return [
                'status' => 'completed',
                'next_step' => $nextStep
            ];
        }

        return [
            'status' => 'next_step',
            'current_step' => $currentStep,
            'next_step' => $nextStep,
            'data' => $registrationData
        ];
    }

    public function completeRegistration(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $registrationData = Cache::get($cacheKey);

        if (!$registrationData) {
            return [
                'status' => 'error',
                'message' => 'Сессия регистрации истекла. Начните заново с команды /start'
            ];
        }

        // Проверяем обязательные поля
        $requiredFields = $this->getRequiredFields();
        $missingFields = [];
        
        foreach ($requiredFields as $field) {
            if (empty($registrationData['data'][$field])) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            return [
                'status' => 'error',
                'message' => 'Не все обязательные поля заполнены: ' . implode(', ', $missingFields),
                'missing_fields' => $missingFields
            ];
        }

        try {
            $player = Player::create([
                'first_name' => $registrationData['data']['first_name'] ?? '',
                'last_name' => $registrationData['data']['last_name'] ?? '',
                'nickname' => $registrationData['data']['nickname'] ?? null,
                'birth_date' => $registrationData['data']['birth_date'] ?? null,
                'gender' => $registrationData['data']['gender'] ?? null,
                'telegram_id' => $telegramId,
                'phone' => $registrationData['data']['phone'] ?? null,
                'email' => $registrationData['data']['email'] ?? null,
                'bio' => $registrationData['data']['bio'] ?? null,
                'preferences' => [],
                'is_active' => true,
            ]);

            // Удаляем данные регистрации из кэша
            Cache::forget($cacheKey);

            Log::info('Пользователь успешно зарегистрирован через Telegram', [
                'telegram_id' => $telegramId,
                'player_id' => $player->id
            ]);

            return [
                'status' => 'success',
                'message' => 'Регистрация успешно завершена! Добро пожаловать в систему спортивной статистики.',
                'player' => $player
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при создании игрока', [
                'telegram_id' => $telegramId,
                'error' => $e->getMessage()
            ]);

            return [
                'status' => 'error',
                'message' => 'Произошла ошибка при регистрации. Попробуйте еще раз или обратитесь к администратору.'
            ];
        }
    }

    /**
     * Отменить регистрацию
     */
    public function cancelRegistration(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        Cache::forget($cacheKey);

        return [
            'status' => 'cancelled',
            'message' => 'Регистрация отменена. Вы можете начать заново с команды /start'
        ];
    }

    /**
     * Пропустить текущий шаг (для необязательных полей)
     */
    public function skipStep(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $registrationData = Cache::get($cacheKey);

        if (!$registrationData) {
            return [
                'status' => 'error',
                'message' => 'Сессия регистрации истекла. Начните заново с команды /start'
            ];
        }

        $currentStep = $registrationData['step'];
        
        // Проверяем, можно ли пропустить текущий шаг
        $optionalSteps = $this->getOptionalFields();
        
        if (!in_array($currentStep, $optionalSteps)) {
            return [
                'status' => 'error',
                'message' => 'Это поле обязательно для заполнения и не может быть пропущено.'
            ];
        }

        // Устанавливаем значение null для пропущенного поля
        $registrationData['data'][$currentStep] = null;
        
        // Переходим к следующему шагу
        $steps = [
            'first_name' => 'last_name',
            'last_name' => 'nickname',
            'nickname' => 'birth_date',
            'birth_date' => 'gender',
            'gender' => 'phone',
            'phone' => 'email',
            'email' => 'bio',
            'bio' => 'complete'
        ];

        $nextStep = $steps[$currentStep] ?? 'complete';
        $registrationData['step'] = $nextStep;
        
        Cache::put($cacheKey, $registrationData, self::CACHE_TTL);

        return [
            'status' => 'skipped',
            'current_step' => $currentStep,
            'next_step' => $nextStep,
            'message' => 'Поле пропущено. Переходим к следующему шагу.',
            'data' => $registrationData
        ];
    }

    /**
     * Получить инструкцию для текущего шага
     */
    public function getStepInstruction(string $step): array
    {
        $instructions = [
            'first_name' => [
                'message' => 'Введите ваше имя:',
                'validation' => 'required|string|max:255',
                'optional' => false
            ],
            'last_name' => [
                'message' => 'Введите вашу фамилию:',
                'validation' => 'required|string|max:255',
                'optional' => false
            ],
            'nickname' => [
                'message' => 'Введите ваш псевдоним (необязательно):',
                'validation' => 'nullable|string|max:255',
                'optional' => true
            ],
            'birth_date' => [
                'message' => 'Введите дату рождения в формате ДД.ММ.ГГГГ (например, 15.03.1990):',
                'validation' => 'nullable|date_format:d.m.Y',
                'optional' => true
            ],
            'gender' => [
                'message' => 'Выберите ваш пол:',
                'validation' => 'required|in:male,female,other',
                'optional' => false,
                'keyboard' => [
                    [
                        ['text' => '👨 Мужской', 'callback_data' => 'gender_male'],
                        ['text' => '👩 Женский', 'callback_data' => 'gender_female']
                    ],
                    [['text' => '🤷 Другое', 'callback_data' => 'gender_other']]
                ]
            ],
            'phone' => [
                'message' => 'Введите ваш номер телефона в формате +79999999999:',
                'validation' => 'required|string|regex:/^\+7[0-9]{10}$/',
                'optional' => false
            ],
            'email' => [
                'message' => 'Введите ваш email (необязательно):',
                'validation' => 'nullable|email|max:255',
                'optional' => true
            ],
            'bio' => [
                'message' => 'Расскажите немного о себе (необязательно):',
                'validation' => 'nullable|string|max:1000',
                'optional' => true
            ]
        ];

        $instruction = $instructions[$step] ?? [
            'message' => 'Неизвестный шаг регистрации',
            'validation' => '',
            'optional' => false
        ];

        // Добавляем кнопку "Пропустить" для необязательных полей
        if ($instruction['optional'] && !isset($instruction['keyboard'])) {
            $instruction['keyboard'] = [
                [['text' => '⏭️ Пропустить', 'callback_data' => 'skip_step']]
            ];
        } elseif ($instruction['optional'] && isset($instruction['keyboard'])) {
            // Если уже есть клавиатура (например, для пола), добавляем кнопку "Пропустить"
            $instruction['keyboard'][] = [['text' => '⏭️ Пропустить', 'callback_data' => 'skip_step']];
        }

        return $instruction;
    }

    /**
     * Валидировать введенные данные
     */
    public function validateStepData(string $step, $value): array
    {
        $instructions = $this->getStepInstruction($step);
        $rules = $instructions['validation'] ?? '';

        if (empty($rules)) {
            return ['valid' => true];
        }

        $validator = Validator::make(['value' => $value], ['value' => $rules]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first('value');
            
            // Кастомные сообщения об ошибках для разных полей
            if ($step === 'phone') {
                $errorMessage = '❌ Неверный формат номера телефона! Пожалуйста, введите номер в формате +79999999999 (начинается с +7, затем 10 цифр).';
            } elseif ($step === 'birth_date') {
                $errorMessage = '❌ Неверный формат даты! Пожалуйста, введите дату в формате ДД.ММ.ГГГГ (например, 15.03.1990).';
            } elseif ($step === 'email' && $value) {
                $errorMessage = '❌ Неверный формат email! Пожалуйста, введите корректный email адрес.';
            }
            
            return [
                'valid' => false,
                'message' => $errorMessage
            ];
        }

        return ['valid' => true];
    }

    /**
     * Получить список обязательных полей
     */
    public function getRequiredFields(): array
    {
        return ['first_name', 'last_name', 'gender', 'phone'];
    }

    /**
     * Получить список необязательных полей
     */
    public function getOptionalFields(): array
    {
        return ['nickname', 'birth_date', 'email', 'bio'];
    }

    /**
     * Получить ключ кэша для пользователя
     */
    private function getCacheKey(int $telegramId): string
    {
        return self::CACHE_PREFIX . $telegramId;
    }
} 