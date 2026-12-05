<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    public function sendMessage(string $message): bool
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.admin_chat_id');

        if (!$token || !$chatId) {
            Log::error('Telegram configuration is missing.');
            return false;
        }

        try {
            $response = Http::timeout(15)
                ->post(
                    "https://api.telegram.org/bot{$token}/sendMessage",
                    [
                        'chat_id' => $chatId,
                        'text' => $message,
                        'parse_mode' => 'HTML',
                    ]
                );

            if (!$response->successful() ||
                !$response->json('ok')) {
                Log::error('Telegram API error', [
                    'response' => $response->json(),
                ]);

                return false;
            }

            return true;

        } catch (\Throwable $e) {
            Log::error('Telegram sending failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
