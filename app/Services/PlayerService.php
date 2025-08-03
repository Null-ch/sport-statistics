<?php

namespace App\Services;

use App\Models\Player;
use Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PlayerService
{
    const CACHE_PREFIX = 'player_edit_';
    const CACHE_TTL = 1800; // 30 минут

    /**
     * Начать процесс редактирования профиля
     */
    public function startEditProfile(int $telegramId): array
    {
        $player = Player::where('telegram_id', $telegramId)->first();
        
        if (!$player) {
            return [
                'status' => 'error',
                'message' => 'Пользователь не найден'
            ];
        }

        $cacheKey = $this->getCacheKey($telegramId);
        $editData = [
            'step' => 'select_field',
            'player_id' => $player->id,
            'data' => []
        ];

        Cache::put($cacheKey, $editData, self::CACHE_TTL);

        return [
            'status' => 'started',
            'message' => 'Выберите поле для редактирования:',
            'player' => $player
        ];
    }

    /**
     * Получить текущее состояние редактирования
     */
    public function getEditState(int $telegramId): ?array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        return Cache::get($cacheKey);
    }

    /**
     * Обновить данные редактирования
     */
    public function updateEditData(int $telegramId, string $field, $value): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $editData = Cache::get($cacheKey);

        if (!$editData) {
            return [
                'status' => 'error',
                'message' => 'Сессия редактирования истекла. Начните заново.'
            ];
        }

        if ($field === 'birth_date' && $value) {
            $date = \DateTime::createFromFormat('d.m.Y', $value);
            if ($date) {
                $value = $date->format('Y-m-d');
            }
        }

        $editData['data'][$field] = $value;
        Cache::put($cacheKey, $editData, self::CACHE_TTL);

        return [
            'status' => 'updated',
            'data' => $editData
        ];
    }

    /**
     * Перейти к следующему шагу редактирования
     */
    public function nextEditStep(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $editData = Cache::get($cacheKey);

        if (!$editData) {
            return [
                'status' => 'error',
                'message' => 'Сессия редактирования истекла. Начните заново.'
            ];
        }

        $currentStep = $editData['step'];
        
        if ($currentStep === 'select_field') {
            // Обновляем шаг в кэше
            $editData['step'] = 'enter_value';
            Cache::put($cacheKey, $editData, self::CACHE_TTL);
            
            return [
                'status' => 'field_selected',
                'next_step' => 'enter_value'
            ];
        } elseif ($currentStep === 'enter_value') {
            return [
                'status' => 'completed',
                'next_step' => 'complete'
            ];
        }

        return [
            'status' => 'error',
            'message' => 'Неизвестный шаг редактирования'
        ];
    }

    /**
     * Завершить редактирование профиля
     */
    public function completeEditProfile(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        $editData = Cache::get($cacheKey);

        if (!$editData) {
            return [
                'status' => 'error',
                'message' => 'Сессия редактирования истекла. Начните заново.'
            ];
        }

        $player = Player::find($editData['player_id']);
        if (!$player) {
            return [
                'status' => 'error',
                'message' => 'Пользователь не найден'
            ];
        }

        try {
            // Список полей, которые можно обновлять в базе данных
            $updatableFields = [
                'first_name', 'last_name', 'nickname', 'birth_date', 
                'gender', 'phone', 'email', 'bio'
            ];
            
            // Обновляем только измененные поля, исключая служебные
            foreach ($editData['data'] as $field => $value) {
                if ($value !== null && in_array($field, $updatableFields)) {
                    $player->$field = $value;
                }
            }

            $player->save();

            // Удаляем данные редактирования из кэша
            Cache::forget($cacheKey);

            // Получаем список обновленных полей
            $updatedFields = [];
            foreach ($editData['data'] as $field => $value) {
                if ($value !== null && in_array($field, $updatableFields)) {
                    $updatedFields[] = $field;
                }
            }

            Log::info('Профиль игрока успешно обновлен', [
                'telegram_id' => $telegramId,
                'player_id' => $player->id,
                'updated_fields' => $updatedFields
            ]);

            return [
                'status' => 'success',
                'message' => 'Профиль успешно обновлен!',
                'player' => $player
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при обновлении профиля игрока', [
                'telegram_id' => $telegramId,
                'error' => $e->getMessage()
            ]);

            return [
                'status' => 'error',
                'message' => 'Произошла ошибка при обновлении профиля. Попробуйте еще раз.'
            ];
        }
    }

    /**
     * Отменить редактирование профиля
     */
    public function cancelEditProfile(int $telegramId): array
    {
        $cacheKey = $this->getCacheKey($telegramId);
        Cache::forget($cacheKey);

        return [
            'status' => 'cancelled',
            'message' => 'Редактирование профиля отменено.'
        ];
    }

    /**
     * Получить инструкцию для текущего шага редактирования
     */
    public function getEditStepInstruction(string $step, string $field = null): array
    {
        if ($step === 'select_field') {
            return [
                'message' => 'Выберите поле для редактирования:',
                'keyboard' => [
                    [
                        ['text' => '✏️ Изменить имя', 'callback_data' => 'edit_field_first_name'],
                        ['text' => '✏️ Изменить фамилию', 'callback_data' => 'edit_field_last_name']
                    ],
                    [
                        ['text' => '✏️ Изменить псевдоним', 'callback_data' => 'edit_field_nickname'],
                        ['text' => '✏️ Изменить дату рождения', 'callback_data' => 'edit_field_birth_date']
                    ],
                    [
                        ['text' => '✏️ Изменить пол', 'callback_data' => 'edit_field_gender'],
                        ['text' => '✏️ Изменить телефон', 'callback_data' => 'edit_field_phone']
                    ],
                    [
                        ['text' => '✏️ Изменить email', 'callback_data' => 'edit_field_email'],
                        ['text' => '✏️ Изменить био', 'callback_data' => 'edit_field_bio']
                    ],
                    [
                        ['text' => '❌ Отменить', 'callback_data' => 'cancel_edit']
                    ]
                ]
            ];
        }

        if ($step === 'enter_value' && $field) {
            $instructions = $this->getFieldInstructions();
            $instruction = $instructions[$field] ?? [
                'message' => 'Введите новое значение:',
                'validation' => 'required|string|max:255',
                'optional' => false
            ];

            // Добавляем кнопку "Отменить" для всех полей
            if (!isset($instruction['keyboard'])) {
                $instruction['keyboard'] = [
                    [['text' => '❌ Отменить', 'callback_data' => 'cancel_edit']]
                ];
            } else {
                $instruction['keyboard'][] = [['text' => '❌ Отменить', 'callback_data' => 'cancel_edit']];
            }

            return $instruction;
        }

        return [
            'message' => 'Неизвестный шаг редактирования',
            'validation' => '',
            'optional' => false
        ];
    }

    /**
     * Валидировать введенные данные для редактирования
     */
    public function validateEditData(string $field, $value): array
    {
        $instructions = $this->getFieldInstructions();
        $rules = $instructions[$field]['validation'] ?? '';

        if (empty($rules)) {
            return ['valid' => true];
        }

        $validator = Validator::make(['value' => $value], ['value' => $rules]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first('value');
            
            // Кастомные сообщения об ошибках для разных полей
            if ($field === 'phone') {
                $errorMessage = '❌ Неверный формат номера телефона! Пожалуйста, введите номер в формате +79999999999 (начинается с +7, затем 10 цифр).';
            } elseif ($field === 'birth_date') {
                $errorMessage = '❌ Неверный формат даты! Пожалуйста, введите дату в формате ДД.ММ.ГГГГ (например, 15.03.1990).';
            } elseif ($field === 'email' && $value) {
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
     * Получить инструкции для всех полей
     */
    private function getFieldInstructions(): array
    {
        return [
            'first_name' => [
                'message' => 'Введите новое имя:',
                'validation' => 'required|string|max:255',
                'optional' => false
            ],
            'last_name' => [
                'message' => 'Введите новую фамилию:',
                'validation' => 'required|string|max:255',
                'optional' => false
            ],
            'nickname' => [
                'message' => 'Введите новый псевдоним (необязательно):',
                'validation' => 'nullable|string|max:255',
                'optional' => true
            ],
            'birth_date' => [
                'message' => 'Введите новую дату рождения в формате ДД.ММ.ГГГГ (например, 15.03.1990):',
                'validation' => 'nullable|date_format:d.m.Y',
                'optional' => true
            ],
            'gender' => [
                'message' => 'Выберите новый пол:',
                'validation' => 'required|in:male,female,other',
                'optional' => false,
                'keyboard' => [
                    [
                        ['text' => '👨 Мужской', 'callback_data' => 'edit_gender_male'],
                        ['text' => '👩 Женский', 'callback_data' => 'edit_gender_female']
                    ],
                    [['text' => '🤷 Другое', 'callback_data' => 'edit_gender_other']]
                ]
            ],
            'phone' => [
                'message' => 'Введите новый номер телефона в формате +79999999999:',
                'validation' => 'required|string|regex:/^\+7[0-9]{10}$/',
                'optional' => false
            ],
            'email' => [
                'message' => 'Введите новый email (необязательно):',
                'validation' => 'nullable|email|max:255',
                'optional' => true
            ],
            'bio' => [
                'message' => 'Введите новую информацию о себе (необязательно):',
                'validation' => 'nullable|string|max:1000',
                'optional' => true
            ]
        ];
    }

    /**
     * Получить игрока по Telegram ID
     */
    public function getPlayerByTelegramId(int $telegramId): ?Player
    {
        return Player::where('telegram_id', $telegramId)->first();
    }

    /**
     * Проверить, является ли пользователь зарегистрированным
     */
    public function isRegisteredUser(int $telegramId): bool
    {
        return Player::where('telegram_id', $telegramId)->exists();
    }

    /**
     * Получить статистику игрока
     */
    public function getPlayerStats(int $telegramId): array
    {
        $player = $this->getPlayerByTelegramId($telegramId);
        
        if (!$player) {
            return [
                'status' => 'error',
                'message' => 'Пользователь не найден'
            ];
        }

        // Здесь будет логика получения статистики из базы данных
        // Пока возвращаем заглушку
        return [
            'status' => 'success',
            'player' => $player,
            'stats' => [
                'total_matches' => 0,
                'wins' => 0,
                'losses' => 0,
                'draws' => 0,
                'win_rate' => 0
            ]
        ];
    }

    /**
     * Получить ключ кэша для пользователя
     */
    private function getCacheKey(int $telegramId): string
    {
        return self::CACHE_PREFIX . $telegramId;
    }
} 