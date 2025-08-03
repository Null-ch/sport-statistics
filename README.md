# Спортивная статистика - Telegram Bot

Проект для регистрации игроков через Telegram бота.

## Функционал

- **Регистрация игроков** через Telegram бота
- **Установка вебхука** для получения обновлений от Telegram
- **Простая система управления** игроками

## Установка

1. Клонируйте репозиторий
2. Установите зависимости: `composer install`
3. Скопируйте `.env.example` в `.env` и настройте переменные окружения
4. Выполните миграции: `php artisan migrate`
5. Установите вебхук: `php artisan telegram:set-webhook`

## Переменные окружения

```env
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_WEBHOOK_URL=https://your-domain.com/api/telegram/webhook
```

## Структура проекта

### Модели
- `Player` - модель игрока с базовыми полями
- `User` - стандартная модель пользователя Laravel

### Контроллеры
- `TelegramWebhookController` - обработка вебхуков от Telegram

### Сервисы
- `TelegramRegistrationService` - логика регистрации игроков

### Миграции
- `create_players_table.php` - таблица игроков
- `create_users_table.php` - таблица пользователей

## Команды

- `php artisan telegram:set-webhook [url]` - установка вебхука для Telegram бота

## API маршруты

- `POST /api/telegram/webhook` - обработка вебхуков от Telegram

## Процесс регистрации

1. Пользователь отправляет `/start` боту
2. Бот запрашивает данные: имя, фамилию, псевдоним, дату рождения, пол, телефон, email, биографию
3. После заполнения всех данных игрок регистрируется в системе
4. Бот отправляет подтверждение регистрации
