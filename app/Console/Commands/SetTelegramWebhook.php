<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Telegram\Bot\Api;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook';
    protected $description = 'Установить webhook для Telegram бота';

    public function handle()
    {
        $url = route('telegram.webhook');

        if (!$url) {
            $this->error('URL webhook не указан. Укажите его в аргументе или в конфигурации.');
            return 1;
        }

        $this->info('Установка webhook для Telegram бота...');
        $this->info('URL: ' . $url);

        try {
            $telegram = new Api(config('services.telegram.bot_token'));
            
            // Устанавливаем webhook
            $result = $telegram->setWebhook(['url' => $url]);
            
            if ($result) {
                $this->info('Webhook успешно установлен!');
                
                // Получаем информацию о webhook для подтверждения
                $webhookInfo = $telegram->getWebhookInfo();
                $this->info('Webhook URL: ' . $webhookInfo->getUrl());
                $this->info('Последняя ошибка: ' . ($webhookInfo->getLastErrorMessage() ?: 'Нет ошибок'));
                
            } else {
                $this->error('Не удалось установить webhook');
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error('Ошибка при установке webhook: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
} 