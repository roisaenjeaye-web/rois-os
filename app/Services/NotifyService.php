<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

class NotifyService
{
    public function __construct(
        protected TelegramService $telegram,
        protected FonnteService $fonnte,
    ) {}

    /**
     * @param  array<string, mixed>|null  $telegramReplyMarkup
     * @return array{telegram: array<string, mixed>, whatsapp: ?array<string, mixed>}
     */
    public function send(
        string $message,
        string $level = 'normal',
        ?array $telegramReplyMarkup = null,
    ): array {
        $whatsappResult = null;

        if ($level === 'urgent') {
            try {
                $whatsappResult = $this->fonnte->sendMessage($message);
            } catch (Throwable $exception) {
                Log::warning('NotifyService: Fonnte dispatch failed, continuing to Telegram.', [
                    'message' => $exception->getMessage(),
                ]);
                $whatsappResult = [
                    'status' => false,
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        $ownerChatId = trim((string) config('services.telegram.owner_chat_id'));
        $telegramResult = ['ok' => false, 'description' => 'Telegram owner chat ID is not configured.'];

        if ($ownerChatId !== '') {
            try {
                $telegramResult = $this->telegram->sendMessage($ownerChatId, $message, $telegramReplyMarkup);
            } catch (Throwable $exception) {
                Log::warning('NotifyService: Telegram dispatch failed.', [
                    'message' => $exception->getMessage(),
                ]);
                $telegramResult = [
                    'ok' => false,
                    'description' => $exception->getMessage(),
                ];
            }
        }

        return [
            'telegram' => $telegramResult,
            'whatsapp' => $whatsappResult,
        ];
    }
}
