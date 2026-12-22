<?php

namespace Tests\Feature;

use App\Models\BudgetSetting;
use App\Models\Task;
use App\Services\FonnteService;
use App\Services\NotifyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HybridNotifyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.rois.cron_secret' => 'super-secret-cron-token',
            'services.rois.campus_ics_url' => '',
            'services.fonnte.token' => 'fonnte-secret-token',
            'services.fonnte.owner_number' => '081234567890',
            'services.fonnte.morning_briefing' => false,
        ]);
    }

    public function test_notify_service_sends_normal_to_telegram_only_and_urgent_to_both(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['123']], 200),
        ]);

        $notify = app(NotifyService::class);

        $notify->send('<b>Normal Update</b>', 'normal');
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com'));

        $notify->send('<b>Urgent Alert</b> <code>12:00</code>', 'urgent');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com/send')
            && $request->hasHeader('Authorization', 'fonnte-secret-token')
            && $request['target'] === '081234567890'
            && $request['message'] === '*Urgent Alert* `12:00`');
    }

    public function test_fonnte_failure_or_exception_does_not_block_telegram_notification(): void
    {
        Http::fake([
            'api.fonnte.com/*' => function (): never {
                throw new ConnectionException('Fonnte timeout');
            },
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $result = app(NotifyService::class)->send('<b>Deadline 1 Jam Lagi</b>', 'urgent');

        $this->assertFalse($result['whatsapp']['status']);
        $this->assertTrue($result['telegram']['ok']);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org'));
    }

    public function test_fonnte_service_handles_http_error_gracefully(): void
    {
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'limit exceeded'], 429),
        ]);

        $result = app(FonnteService::class)->sendMessage('Test message');

        $this->assertFalse($result['status']);
        $this->assertSame('limit exceeded', $result['reason']);
    }

    public function test_cron_morning_respects_wa_morning_briefing_flag_and_urgent_always_sends_both(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        // 1. Morning with WA_MORNING_BRIEFING=false -> Telegram only
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=morning')
            ->assertOk()
            ->assertJson(['telegram_sent' => true, 'whatsapp_sent' => false]);

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com'));

        // 2. Morning with WA_MORNING_BRIEFING=true -> Telegram + Fonnte
        config(['services.fonnte.morning_briefing' => true]);
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=morning')
            ->assertOk()
            ->assertJson(['telegram_sent' => true, 'whatsapp_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com/send')
            && str_contains((string) $request['message'], 'Morning Briefing rois-os'));

        // 3. Urgent deadline <= 3h -> Telegram + Fonnte
        Task::factory()->create([
            'title' => 'Submit UAS',
            'deadline' => now('Asia/Jakarta')->addHour(),
            'status' => Task::STATUS_PENDING,
            'reminded_level' => 0,
        ]);

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=urgent')
            ->assertOk()
            ->assertJson(['notified' => 1, 'telegram_sent' => true, 'whatsapp_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com/send')
            && str_contains((string) $request['message'], 'Submit UAS'));
    }

    public function test_cashflow_anti_boros_escalates_to_whatsapp_only_on_big_expense_or_exceeded_budget(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        BudgetSetting::factory()->create([
            'daily_limit' => 50000,
            'weekly_limit' => 350000,
            'monthly_limit' => 1500000,
            'big_expense_threshold' => 100000,
        ]);

        // Small expense (20rb < 50rb limit & < 100rb threshold) -> Telegram only
        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '999888777'],
                'text' => '/catat keluar 20000 Makan Siang',
            ],
        ])->assertOk();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com'));

        // Big / budget-exceeded expense -> Telegram AND WhatsApp
        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '999888777'],
                'text' => '/catat keluar 120000 Servis Motor',
            ],
        ])->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com/send')
            && str_contains((string) $request['message'], 'Pengeluaran besar mendadak Rp 120.000'));
    }
}
