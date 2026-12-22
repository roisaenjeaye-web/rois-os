<?php

namespace Tests\Feature;

use App\Models\BettaSchedule;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\Task;
use App\Models\TradeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.rois.cron_secret' => 'super-secret-cron-token',
            'services.rois.campus_ics_url' => 'https://lms.kampus.test/calendar.ics',
        ]);
    }

    public function test_rejects_invalid_or_missing_cron_token(): void
    {
        $this->getJson('/api/cron/run?mode=morning')->assertStatus(403);
        $this->getJson('/api/cron/run?token=wrong&mode=morning')->assertStatus(403);
    }

    public function test_morning_mode_syncs_ics_and_sends_combined_briefing(): void
    {
        $now = now('Asia/Jakarta');
        $todayDay = mb_strtolower($now->englishDayOfWeek);
        $tomorrowIso = $now->copy()->addDay()->utc()->format('Ymd\THis\Z');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:morning-ics-1',
            'SUMMARY:Tugas Cloud Computing',
            "DTEND:{$tomorrowIso}",
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        Http::fake([
            'lms.kampus.test/*' => Http::response($ics, 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        ClassSchedule::factory()->create([
            'day_of_week' => $todayDay,
            'course_name' => 'Pemrograman Web',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'is_active' => true,
        ]);

        $betta = BettaSchedule::factory()->create([
            'tank_name' => 'Tank Nemo',
            'activity' => 'karantina',
            'schedule_type' => 'interval',
            'schedule_value' => '2',
            'last_done_at' => null,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=morning');

        $response->assertOk()->assertJson([
            'ok' => true,
            'mode' => 'morning',
            'tasks_briefed' => 1,
            'telegram_sent' => true,
        ]);

        $syncedTask = Task::query()->where('external_uid', 'morning-ics-1')->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $syncedTask->reminded_level);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/sendMessage')
            && str_contains((string) $request['text'], 'Pemrograman Web')
            && str_contains((string) $request['text'], 'Tugas Cloud Computing')
            && str_contains((string) $request['text'], 'Tank Nemo')
            && data_get($request->data(), 'reply_markup.inline_keyboard.0.0.callback_data') === "done_betta:{$betta->id}");
    }

    public function test_urgent_mode_notifies_tasks_within_3_hours_once(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $urgentTask = Task::factory()->create([
            'title' => 'Upload PDF Laporan',
            'deadline' => now('Asia/Jakarta')->addHours(2),
            'status' => Task::STATUS_PENDING,
            'reminded_level' => 1,
        ]);

        $laterTask = Task::factory()->create([
            'title' => 'Tugas Minggu Depan',
            'deadline' => now('Asia/Jakarta')->addDays(5),
            'status' => Task::STATUS_PENDING,
            'reminded_level' => 0,
        ]);

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=urgent')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'urgent', 'notified' => 1, 'telegram_sent' => true]);

        $this->assertSame(3, $urgentTask->fresh()->reminded_level);
        $this->assertSame(0, $laterTask->fresh()->reminded_level);

        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], 'Upload PDF Laporan'));

        // Second urgent run must not re-notify the same task
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=urgent')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'urgent', 'notified' => 0]);
    }

    public function test_weekly_mode_sends_cashflow_trading_and_task_recap(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        Cashflow::factory()->create(['type' => 'income', 'amount' => 1000000, 'logged_at' => now('Asia/Jakarta')->subDays(2)]);
        Cashflow::factory()->create(['type' => 'expense', 'amount' => 250000, 'logged_at' => now('Asia/Jakarta')->subDay()]);
        // Older than 7 days - should be excluded
        Cashflow::factory()->create(['type' => 'expense', 'amount' => 900000, 'logged_at' => now('Asia/Jakarta')->subDays(10)]);

        TradeLog::factory()->create(['result' => 'win', 'pnl_amount' => 100.00, 'traded_at' => now('Asia/Jakarta')->subDays(2)]);
        TradeLog::factory()->create(['result' => 'loss', 'pnl_amount' => -40.00, 'traded_at' => now('Asia/Jakarta')->subDay()]);

        Task::factory()->create(['status' => Task::STATUS_DONE]);

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=weekly')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'weekly', 'telegram_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], '1.000.000')
            && str_contains((string) $request['text'], '250.000')
            && str_contains((string) $request['text'], '+Rp 750.000')
            && str_contains((string) $request['text'], 'Win-Rate: <b>50%</b>')
            && str_contains((string) $request['text'], '+60.00')
            && str_contains((string) $request['text'], 'Tugas Selesai Minggu Ini: <b>1</b>'));
    }
}
