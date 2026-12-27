<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\KingdomEvent;
use App\Services\ControlPlane\HmacSignatureService;
use App\Services\NotifyService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KingdomJockeyWebhookController extends Controller
{
    public function __construct(
        protected NotifyService $notify,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $hmacSecret = trim((string) config('services.general.webhook_secret'));
        $hmacOk = $hmacSecret !== '' && app(HmacSignatureService::class)->verify($request, $hmacSecret, 60);
        $configuredSecret = trim((string) config('services.kingdom_jockey.webhook_secret')) ?: trim((string) config('services.rois.cron_secret'));
        $providedSecret = (string) ($request->header('X-KJ-Secret') ?: $request->header('X-Cron-Secret', ''));
        $legacyOk = $configuredSecret !== '' && $providedSecret !== '' && hash_equals($configuredSecret, $providedSecret);
        if (! $hmacOk && ! $legacyOk) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'external_ref' => ['nullable', 'string', 'max:255'],
            'event_type' => ['nullable', Rule::in(['new_order', 'order_paid', 'order_done', 'alert', 'manual'])],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in([KingdomEvent::STATUS_OPEN, KingdomEvent::STATUS_IN_PROGRESS, KingdomEvent::STATUS_DONE])],
            'payload_url' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'auto_cashflow' => ['nullable', 'boolean'],
        ]);

        $eventType = $validated['event_type'] ?? 'new_order';
        $defaultStatus = $eventType === 'order_done' ? KingdomEvent::STATUS_DONE : KingdomEvent::STATUS_OPEN;
        $status = $validated['status'] ?? $defaultStatus;
        $amount = (int) ($validated['amount'] ?? 0);
        $externalRef = ! empty($validated['external_ref']) ? trim($validated['external_ref']) : null;

        $attributes = [
            'event_type' => $eventType,
            'title' => $validated['title'],
            'amount' => $amount,
            'status' => $status,
            'payload_url' => $validated['payload_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'occurred_at' => now('Asia/Jakarta'),
        ];

        $event = $externalRef !== null
            ? KingdomEvent::updateOrCreate(['external_ref' => $externalRef], $attributes)
            : KingdomEvent::query()->create($attributes);

        $cashflowLogged = false;
        if ($request->boolean('auto_cashflow') && $amount > 0 && $event->wasRecentlyCreated) {
            Cashflow::query()->create([
                'type' => Cashflow::TYPE_INCOME,
                'category' => 'Kingdom Jockey',
                'amount' => $amount,
                'notes' => $event->title,
                'logged_at' => now('Asia/Jakarta'),
            ]);
            $cashflowLogged = true;
        }

        $badge = match ($eventType) {
            'new_order' => '👑 <b>ORDER BARU KINGDOM JOCKEY</b>',
            'order_paid' => '💳 <b>PEMBAYARAN DITERIMA — KINGDOM JOCKEY</b>',
            'order_done' => '✅ <b>ORDER SELESAI — KINGDOM JOCKEY</b>',
            'alert' => '🚨 <b>ALERT KINGDOM JOCKEY</b>',
            default => '🎮 <b>UPDATE KINGDOM JOCKEY</b>',
        };

        $lines = [
            "{$badge} (#{$event->id})",
            '• Item: <b>'.TelegramService::escape($event->title).'</b>',
        ];
        if ($amount > 0) {
            $lines[] = '• Nominal: <b>Rp '.number_format($amount, 0, ',', '.').'</b>';
        }
        if (! empty($event->notes)) {
            $lines[] = '• Catatan: '.TelegramService::escape($event->notes);
        }
        if (! empty($event->payload_url)) {
            $lines[] = '• Link Admin: '.TelegramService::escape($event->payload_url);
        }

        $level = in_array($eventType, ['new_order', 'order_paid', 'alert'], true) ? 'urgent' : 'normal';
        $notifyResult = $this->notify->send(implode("\n", $lines), $level);

        return response()->json([
            'ok' => true,
            'event_id' => $event->id,
            'cashflow_logged' => $cashflowLogged,
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
            'whatsapp_sent' => (bool) ($notifyResult['whatsapp']['status'] ?? false),
        ]);
    }
}
