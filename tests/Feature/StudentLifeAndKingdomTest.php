<?php

namespace Tests\Feature;

use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\CourseAttendance;
use App\Models\KingdomEvent;
use App\Models\LifestyleLog;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudentLifeAndKingdomTest extends TestCase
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
            'services.kingdom_jockey.url' => 'https://kingdomjockey.com',
            'services.kingdom_jockey.admin_url' => 'https://kingdomjockey.com/admin',
            'services.kingdom_jockey.webhook_secret' => 'kj-secret-key',
        ]);
    }

    public function test_absen_command_and_cron_absen_reminder_work_together(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $now = now('Asia/Jakarta');
        $todayDay = mb_strtolower($now->englishDayOfWeek);

        ClassSchedule::factory()->create([
            'day_of_week' => $todayDay,
            'course_name' => 'Basis Data Terdistribusi',
            'start_time' => $now->copy()->addMinutes(10)->format('H:i:00'),
            'end_time' => $now->copy()->addMinutes(110)->format('H:i:00'),
            'room_or_link' => 'R.401',
            'is_active' => true,
        ]);

        // Cron mode=absen detects class starting in 10 mins and sends hybrid urgent reminder
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=absen')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'absen', 'notified' => 1, 'telegram_sent' => true, 'whatsapp_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.fonnte.com/send')
            && str_contains((string) $request['message'], 'Basis Data Terdistribusi'));

        // User sends /absen hadir -> matches today's class automatically
        $this->postOwnerMessage('/absen hadir')->assertOk();

        $this->assertDatabaseHas('course_attendances', [
            'course_name' => 'Basis Data Terdistribusi',
            'meeting_number' => 1,
            'status' => CourseAttendance::STATUS_HADIR,
        ]);

        // Subsequent mode=absen must not re-notify since today's attendance is marked
        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=absen')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'absen', 'notified' => 0]);

        // Rekap /absen
        $this->postOwnerMessage('/absen')->assertOk();
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org')
            && str_contains((string) ($request['text'] ?? ''), 'Basis Data Terdistribusi')
            && str_contains((string) ($request['text'] ?? ''), '1/15 hadir'));
    }

    public function test_workout_game_and_hariini_commands(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        Task::factory()->create([
            'title' => 'Submit Tugas Hari Ini',
            'deadline' => now('Asia/Jakarta')->addHours(2),
            'status' => Task::STATUS_PENDING,
        ]);

        $this->postOwnerMessage('/workout PushDay 45 Bench press naik')->assertOk();
        $this->postOwnerMessage('/game Valorant 90 Competitive duo')->assertOk();

        $this->assertDatabaseHas('lifestyle_logs', [
            'category' => LifestyleLog::CATEGORY_WORKOUT,
            'activity' => 'PushDay',
            'duration_minutes' => 45,
        ]);
        $this->assertDatabaseHas('lifestyle_logs', [
            'category' => LifestyleLog::CATEGORY_GAMING,
            'activity' => 'Valorant',
            'duration_minutes' => 90,
        ]);

        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'ada 1 tugas deadline hari ini'));

        $this->postOwnerMessage('/hariini')->assertOk();
        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'Command Center Hari Ini')
            && str_contains((string) ($request['text'] ?? ''), '45m workout | 90m gaming'));
    }

    public function test_kingdom_jockey_webhook_and_telegram_commands(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $payload = [
            'external_ref' => 'KJ-ORD-777',
            'event_type' => 'order_paid',
            'title' => 'Joki Mythic 25 Bintang',
            'amount' => 250000,
            'payload_url' => 'https://kingdomjockey.com/admin/orders/777',
            'notes' => 'Akun MLBB server Indo',
            'auto_cashflow' => true,
        ];

        $this->postJson('/api/kingdom-jockey/webhook', $payload)->assertStatus(403);

        $this->postJson('/api/kingdom-jockey/webhook', $payload, ['X-KJ-Secret' => 'kj-secret-key'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cashflow_logged' => true,
                'telegram_sent' => true,
                'whatsapp_sent' => true,
            ]);

        $this->assertDatabaseHas('kingdom_events', [
            'external_ref' => 'KJ-ORD-777',
            'title' => 'Joki Mythic 25 Bintang',
            'amount' => 250000,
            'status' => KingdomEvent::STATUS_OPEN,
        ]);
        $this->assertDatabaseHas('cashflows', [
            'type' => Cashflow::TYPE_INCOME,
            'category' => 'Kingdom Jockey',
            'amount' => 250000,
        ]);

        // Re-sending webhook with same external_ref must not duplicate cashflow or event
        $this->postJson('/api/kingdom-jockey/webhook', $payload, ['X-KJ-Secret' => 'kj-secret-key'])
            ->assertOk()
            ->assertJson(['cashflow_logged' => false]);

        $this->assertDatabaseCount('kingdom_events', 1);
        $this->assertDatabaseCount('cashflows', 1);

        $event = KingdomEvent::query()->firstOrFail();
        $this->postOwnerMessage("/kj selesai {$event->id}")->assertOk();
        $this->assertSame(KingdomEvent::STATUS_DONE, $event->fresh()->status);

        $this->postOwnerMessage('/kj order 120rb Joki Rank Epic')->assertOk();
        $this->assertDatabaseHas('kingdom_events', ['title' => 'Joki Rank Epic', 'amount' => 120000]);
    }

    public function test_dashboard_tabs_and_crud_for_attendance_lifestyle_and_kingdom(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $this->withSession($session)->post('/dashboard/attendance', [
            'course_name' => 'Kecerdasan Buatan',
            'status' => 'hadir',
        ])->assertRedirect('/dashboard?tab=attendance');

        $this->withSession($session)->post('/dashboard/lifestyle', [
            'category' => 'workout',
            'activity' => 'Lari Sore',
            'duration_minutes' => 35,
        ])->assertRedirect('/dashboard?tab=lifestyle');

        $this->withSession($session)->post('/dashboard/kingdom', [
            'title' => 'Boost Immortal #99',
            'amount' => 300000,
            'status' => 'open',
        ])->assertRedirect('/dashboard?tab=kingdom');

        $kj = KingdomEvent::query()->firstOrFail();
        $this->withSession($session)->patch("/dashboard/kingdom/{$kj->id}/toggle")->assertRedirect('/dashboard?tab=kingdom');
        $this->assertSame(KingdomEvent::STATUS_IN_PROGRESS, $kj->fresh()->status);

        foreach (['attendance', 'lifestyle', 'kingdom'] as $tab) {
            $this->withSession($session)->get("/dashboard?tab={$tab}")->assertOk();
        }
    }

    protected function postOwnerMessage(string $text)
    {
        return $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '999888777'],
                'text' => $text,
            ],
        ]);
    }
}
