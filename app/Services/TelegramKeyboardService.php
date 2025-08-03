<?php

namespace App\Services;

use App\Services\MatchServiceFactory;

class TelegramKeyboardService
{
    /**
     * Получить основную клавиатуру для зарегистрированных пользователей
     */
    public function getMainKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '⚽ Добавить матч'],
                    ['text' => '👤 Изменить свои данные']
                ],
                [
                    ['text' => '📊 Моя статистика игр'],
                    ['text' => '❓ Помощь']
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false,
            'selective' => false
        ];
    }

    /**
     * Получить inline клавиатуру для зарегистрированных пользователей
     */
    public function getMainInlineKeyboard(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '⚽ Добавить матч', 'callback_data' => 'add_match'],
                    ['text' => '👤 Изменить данные', 'callback_data' => 'edit_profile']
                ],
                [
                    ['text' => '📊 Моя статистика', 'callback_data' => 'my_stats'],
                    ['text' => '❓ Помощь', 'callback_data' => 'help']
                ]
            ]
        ];
    }

    /**
     * Получить клавиатуру для добавления матча
     */
    public function getAddMatchKeyboard(): array
    {
        $sports = MatchServiceFactory::getSupportedSports();
        $keyboard = [];
        
        // Группируем виды спорта по 2 в ряд
        $sportRows = array_chunk($sports, 2, true);
        
        foreach ($sportRows as $row) {
            $keyboardRow = [];
            foreach ($row as $sportKey => $sportName) {
                $keyboardRow[] = ['text' => $sportName, 'callback_data' => "add_match_{$sportKey}"];
            }
            $keyboard[] = $keyboardRow;
        }
        
        // Добавляем кнопку "Назад"
        $keyboard[] = [['text' => '🔙 Назад', 'callback_data' => 'back_to_main']];
        
        return [
            'inline_keyboard' => $keyboard
        ];
    }

    /**
     * Получить клавиатуру для редактирования профиля
     */
    public function getEditProfileKeyboard(): array
    {
        return [
            'inline_keyboard' => [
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
                    ['text' => '🔙 Назад', 'callback_data' => 'back_to_main']
                ]
            ]
        ];
    }



    /**
     * Получить клавиатуру для подтверждения матча
     */
    public function getMatchConfirmationKeyboard(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Подтвердить', 'callback_data' => 'confirm_match'],
                    ['text' => '❌ Отменить', 'callback_data' => 'cancel_match']
                ]
            ]
        ];
    }
} 