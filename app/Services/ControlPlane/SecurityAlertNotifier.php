<?php
namespace App\Services\ControlPlane;
use App\Services\TelegramService;
use Throwable;

class SecurityAlertNotifier
{
    public function __construct(protected TelegramService $telegram) {}

    public function notify(string $title, array $lines = []): bool
    {
        $token = trim((string) config('services.telegram.bot_token'));
        $chatId = trim((string) config('services.telegram.owner_chat_id'));
        if ($token === '' || $chatId === '') return false;
        $msg = ["🚨 <b>".TelegramService::escape($title).'</b>'];
        foreach ($lines as $line) $msg[] = '• '.TelegramService::escape((string) $line);
        try {
            $res = $this->telegram->sendMessage(implode("\n", $msg));
            return (bool) ($res['ok'] ?? false);
        } catch (Throwable) {
            return false;
        }
    }
}
