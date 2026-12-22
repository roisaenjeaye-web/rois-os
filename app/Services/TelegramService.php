<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramService
{
    public function sendMessage(
        string|int $chatId,
        string $text,
        ?array $replyMarkup = null,
        string $parseMode = 'HTML',
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->post('sendMessage', $payload);
    }

    public function answerCallbackQuery(
        string $callbackQueryId,
        string $text = '',
        bool $showAlert = false,
    ): array {
        $payload = [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert,
        ];

        return $this->post('answerCallbackQuery', $payload);
    }

    public function editMessageText(
        string|int $chatId,
        int $messageId,
        string $text,
        ?array $replyMarkup = null,
        string $parseMode = 'HTML',
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->post('editMessageText', $payload);
    }

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function post(string $method, array $payload): array
    {
        $token = (string) config('services.telegram.bot_token');
        if ($token === '') {
            Log::warning("TelegramService: TELEGRAM_BOT_TOKEN is empty when calling {$method}.");

            return [
                'ok' => false,
                'description' => 'Telegram bot token is not configured.',
            ];
        }

        try {
            $response = Http::timeout(4)
                ->connectTimeout(2)
                ->acceptJson()
                ->post("https://api.telegram.org/bot{$token}/{$method}", $payload);

            $data = $response->json();

            if ($response->failed() || ! is_array($data)) {
                Log::warning("TelegramService: {$method} failed", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return is_array($data) ? $data : [
                    'ok' => false,
                    'status' => $response->status(),
                ];
            }

            return $data;
        } catch (Throwable $exception) {
            Log::warning("TelegramService: {$method} exception", [
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'description' => $exception->getMessage(),
            ];
        }
    }
}
