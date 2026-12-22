<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FonnteService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.fonnte.token')) !== ''
            && trim((string) config('services.fonnte.owner_number')) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function sendMessage(string $message, ?string $target = null): array
    {
        $token = trim((string) config('services.fonnte.token'));
        $recipient = trim((string) ($target ?? config('services.fonnte.owner_number')));

        if ($token === '' || $recipient === '') {
            return [
                'status' => false,
                'reason' => 'Fonnte token or target number is not configured.',
            ];
        }

        $formattedMessage = $this->formatForWhatsApp($message);

        try {
            $response = Http::asForm()
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->timeout(4)
                ->connectTimeout(2)
                ->post('https://api.fonnte.com/send', [
                    'target' => $recipient,
                    'message' => $formattedMessage,
                    'countryCode' => '62',
                ]);

            $data = $response->json();

            if ($response->failed() || ! is_array($data) || ($data['status'] ?? false) !== true) {
                Log::warning('FonnteService: send failed or limited', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return is_array($data) ? $data : [
                    'status' => false,
                    'http_status' => $response->status(),
                ];
            }

            return $data;
        } catch (Throwable $exception) {
            Log::warning('FonnteService: exception while sending WhatsApp message', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'status' => false,
                'reason' => $exception->getMessage(),
            ];
        }
    }

    public function formatForWhatsApp(string $html): string
    {
        $converted = preg_replace('/<a\s+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '$2 ($1)', $html) ?? $html;
        $converted = preg_replace('/<\/?b>/i', '*', $converted) ?? $converted;
        $converted = preg_replace('/<\/?i>/i', '_', $converted) ?? $converted;
        $converted = preg_replace('/<\/?code>/i', '`', $converted) ?? $converted;
        $plain = strip_tags($converted);

        return trim(html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
