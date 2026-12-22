<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Task;
use App\Services\ReminderStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CountdownReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.rois.cron_secret' => 'super-secret-cron-token',
            'services.rois.owner_email' => 'owner@rois-os.local',
            'services.rois.owner_password' => 'secret-pass-123',
            'services.fonnte.token' => 'fonnte-secret-token',
            'services.fonnte.owner_number' => '081234567890',
        ]);
    }

    public function test_all_24_countdown_thresholds_resolve_monotonically_from_h30_to_d30(): void
    {
        $now = Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta');
        $this->travelTo($now);

        /** @var ReminderStageService $service */
        $service = app(ReminderStageService::class);

        $expectedStages = [
            'h-30', 'h-20', 'h-10', 'h-7', 'h-5', 'h-3', 'h-2', 'h-1',
            'j-12', 'j-6', 'j-4', 'j-3', 'j-2', 'j-1',
            'm-45', 'm-30', 'm-20', 'm-10', 'm-5', 'm-4', 'm-3', 'm-2', 'm-1',
            'd-30',
        ];

        $this->assertSame($expectedStages, array_keys(ReminderStageService::STAGES));

        $task = Task::factory()->create([
            'title' => 'Deadline Proyek Akhir',
            'source' => Task::SOURCE_JANJI,
            'deadline' => $now->copy()->addDays(40),
            'status' => Task::STATUS_PENDING,
            'reminded_stage' => null,
        ]);

        // Outside 30 days horizon must not match
        $this->assertNull($service->resolveDueStageForTask($task, $now));

        foreach ($expectedStages as $stage) {
            $seconds = ReminderStageService::STAGES[$stage]['seconds'];
            $task->deadline = $now->copy()->addSeconds($seconds);
            $resolved = $service->resolveDueStageForTask($task, $now);

            $this->assertSame($stage, $resolved, "Expected stage {$stage} for {$seconds}s offset");

            $task->reminded_stage = $resolved;
            $this->assertNull($service->resolveDueStageForTask($task, $now), "Stage {$stage} must not fire twice");
        }
    }

    public function test_cron_tick_excludes_class_schedules_and_routes_normal_vs_urgent_channels(): void
    {
        $now = Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta');
        $this->travelTo($now);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        // Recurring class schedule starting in 10 minutes must NOT trigger tick reminders
        ClassSchedule::factory()->create([
            'day_of_week' => mb_strtolower($now->englishDayOfWeek),
            'course_name' => 'Matkul Tidak Ikut Tick',
            'start_time' => $now->copy()->addMinutes(10)->format('H:i:00'),
            'end_time' => $now->copy()->addMinutes(100)->format('H:i:00'),
            'is_active' => true,
        ]);

        $janjiTask = Task::factory()->create([
            'title' => 'Janji Bimbingan Dosen',
            'source' => Task::SOURCE_JANJI,
            'deadline' => $now->copy()->addDays(10),
            'status' => Task::STATUS_PENDING,
        ]);

        $urgentTask = Task::factory()->create([
            'title' => 'Konfirmasi Transfer Penting',
            'source' => Task::SOURCE_URGENT,
            'deadline' => $now->copy()->addSeconds(25),
            'status' => Task::STATUS_PENDING,
        ]);

        $response = $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=tick');

        $response->assertOk()->assertJson([
            'ok' => true,
            'mode' => 'tick',
            'notified' => 2,
            'telegram_sent' => true,
            'whatsapp_sent' => true,
        ]);

        $this->assertSame('h-10', $janjiTask->fresh()->reminded_stage);
        $this->assertSame('d-30', $urgentTask->fresh()->reminded_stage);
        $this->assertSame(3, $urgentTask->fresh()->reminded_level);

        // Class schedule name must never appear in Telegram/Fonnte output
        Http::assertNotSent(fn (Request $req): bool => str_contains((string) ($req['text'] ?? $req['message'] ?? ''), 'Matkul Tidak Ikut Tick'));

        // WhatsApp (Fonnte) receives ONLY urgent stage (D-30), NOT normal H-10
        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), 'api.fonnte.com')
            && str_contains((string) $req['message'], '[D-30]')
            && str_contains((string) $req['message'], 'Konfirmasi Transfer Penting')
            && ! str_contains((string) $req['message'], 'Janji Bimbingan Dosen'));

        // Telegram receives both normal [H-10] and urgent [D-30]
        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), 'api.telegram.org')
            && str_contains((string) ($req['text'] ?? ''), '[H-10]')
            && str_contains((string) ($req['text'] ?? ''), 'Janji Bimbingan Dosen'));

        // Re-running tick immediately sends nothing
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=tick')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'tick', 'notified' => 0]);
    }

    public function test_telegram_janji_urgent_commands_and_dashboard_live_tick_endpoint(): void
    {
        $now = Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta');
        $this->travelTo($now);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => '999888777'], 'text' => '/janji Ketemu Client | 2027-02-15 14:00'],
        ])->assertOk();

        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => '999888777'], 'text' => '/urgent Bayar Kos | 2026-12-23 12:00'],
        ])->assertOk();

        $this->assertDatabaseHas('tasks', ['title' => 'Ketemu Client', 'source' => Task::SOURCE_JANJI]);
        $this->assertDatabaseHas('tasks', ['title' => 'Bayar Kos', 'source' => Task::SOURCE_URGENT]);

        $precisionTask = Task::factory()->create([
            'title' => 'Submit OTP Token',
            'source' => Task::SOURCE_URGENT,
            'deadline' => $now->copy()->addSeconds(45),
            'status' => Task::STATUS_PENDING,
        ]);

        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $this->withSession($session)
            ->postJson('/dashboard/reminders/tick')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'notified' => 1,
                'stages' => ['m-1'],
                'next_checkpoint' => [
                    'next_stage' => 'd-30',
                    'trigger_in_seconds' => 15,
                    'task_title' => 'Submit OTP Token',
                ],
            ]);

        $this->assertSame('m-1', $precisionTask->fresh()->reminded_stage);

        $this->artisan('rois:reminders')->assertSuccessful();
    }
}
