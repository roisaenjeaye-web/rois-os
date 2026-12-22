<?php

namespace Tests\Feature;

use App\Models\BettaSchedule;
use App\Models\ClassSchedule;
use App\Models\Task;
use App\Services\IcsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rois.owner_email' => 'owner@rois-os.local',
            'services.rois.owner_password' => 'secret-pass-123',
            'services.rois.cron_secret' => 'calendar-feed-secret',
        ]);
    }

    public function test_calendar_events_endpoint_requires_owner_auth(): void
    {
        $this->get('/dashboard/calendar-events')->assertRedirect('/login');
        $this->getJson('/dashboard/calendar-events')->assertStatus(401);
    }

    public function test_calendar_tab_renders_fullcalendar_cdn_and_ics_feed_box(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $response = $this->withSession($session)->get('/dashboard?tab=calendar');

        $response->assertOk()
            ->assertSee('fullcalendar@6.1.15/index.global.min.js')
            ->assertSee('rois-calendar')
            ->assertSee('/api/calendar.ics?token=calendar-feed-secret');
    }

    public function test_calendar_events_endpoint_combines_tasks_classes_and_betta_with_expected_colors(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];
        $now = now('Asia/Jakarta');

        $pendingTask = Task::factory()->create([
            'title' => 'Laporan Akhir',
            'status' => Task::STATUS_PENDING,
            'deadline' => $now->copy()->addDays(1)->setTime(23, 59),
        ]);

        $doneTask = Task::factory()->create([
            'title' => 'Tugas Lama',
            'status' => Task::STATUS_DONE,
            'deadline' => $now->copy()->addDays(2)->setTime(15, 0),
        ]);

        $activeClass = ClassSchedule::factory()->create([
            'day_of_week' => 'monday',
            'course_name' => 'Algoritma Lanjut',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'room_or_link' => 'R.302',
            'is_active' => true,
        ]);

        ClassSchedule::factory()->create([
            'day_of_week' => 'monday',
            'course_name' => 'Matkul Nonaktif',
            'is_active' => false,
        ]);

        $betta = BettaSchedule::factory()->create([
            'tank_name' => 'Tank Red Koi',
            'activity' => 'ganti_air',
            'schedule_type' => BettaSchedule::TYPE_INTERVAL,
            'schedule_value' => '3',
            'last_done_at' => null,
            'is_active' => true,
        ]);

        BettaSchedule::factory()->create([
            'tank_name' => 'Tank Paused',
            'is_active' => false,
        ]);

        $start = $now->copy()->startOfDay()->toIso8601String();
        $end = $now->copy()->addDays(8)->endOfDay()->toIso8601String();

        $response = $this->withSession($session)->getJson(
            '/dashboard/calendar-events?start='.urlencode($start).'&end='.urlencode($end)
        );

        $response->assertOk();
        $events = collect($response->json());

        $pendingEvent = $events->firstWhere('id', "task-{$pendingTask->id}");
        $this->assertNotNull($pendingEvent);
        $this->assertSame('#ef4444', $pendingEvent['color']);
        $this->assertTrue($pendingEvent['extendedProps']['can_mark_done']);

        $doneEvent = $events->firstWhere('id', "task-{$doneTask->id}");
        $this->assertNotNull($doneEvent);
        $this->assertSame('#64748b', $doneEvent['color']);
        $this->assertFalse($doneEvent['extendedProps']['can_mark_done']);

        $classEvents = $events->filter(fn (array $e): bool => str_starts_with($e['id'], "schedule-{$activeClass->id}-"));
        $this->assertGreaterThanOrEqual(1, $classEvents->count());
        $this->assertSame('#3b82f6', $classEvents->first()['color']);
        $this->assertFalse($events->contains(fn (array $e): bool => str_contains($e['title'], 'Matkul Nonaktif')));

        $bettaEvents = $events->filter(fn (array $e): bool => str_starts_with($e['id'], "betta-{$betta->id}-"));
        $this->assertGreaterThanOrEqual(2, $bettaEvents->count());
        $this->assertSame('#10b981', $bettaEvents->first()['color']);
        $this->assertTrue($bettaEvents->first()['extendedProps']['can_mark_done']);
        $this->assertFalse($events->contains(fn (array $e): bool => str_contains($e['title'], 'Tank Paused')));
    }

    public function test_marking_task_and_betta_done_from_calendar_redirects_back_to_calendar_tab(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $task = Task::factory()->create(['status' => Task::STATUS_PENDING]);
        $betta = BettaSchedule::factory()->create(['last_done_at' => null]);

        $this->withSession($session)
            ->patch("/dashboard/tasks/{$task->id}/toggle", ['redirect_tab' => 'calendar'])
            ->assertRedirect('/dashboard?tab=calendar');

        $this->assertSame(Task::STATUS_DONE, $task->fresh()->status);

        $this->withSession($session)
            ->patch("/dashboard/betta/{$betta->id}/done", ['redirect_tab' => 'calendar'])
            ->assertRedirect('/dashboard?tab=calendar');

        $this->assertNotNull($betta->fresh()->last_done_at);
    }

    public function test_ics_feed_endpoint_validates_token_and_exports_pending_tasks_and_active_classes(): void
    {
        $this->get('/api/calendar.ics')->assertStatus(403);
        $this->get('/api/calendar.ics?token=wrong-token')->assertStatus(403);

        Task::factory()->create([
            'title' => 'Submit Tugas Jarkom',
            'source' => Task::SOURCE_KULIAH,
            'deadline' => '2026-12-26 23:59:00',
            'status' => Task::STATUS_PENDING,
            'link' => 'https://lms.kampus.test/tugas/1',
        ]);

        Task::factory()->create([
            'title' => 'Tugas Sudah Selesai',
            'status' => Task::STATUS_DONE,
        ]);

        ClassSchedule::factory()->create([
            'day_of_week' => 'wednesday',
            'course_name' => 'Keamanan Informasi',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'room_or_link' => 'Gedung B 401',
            'is_active' => true,
        ]);

        ClassSchedule::factory()->create([
            'day_of_week' => 'thursday',
            'course_name' => 'Jadwal Nonaktif',
            'is_active' => false,
        ]);

        $response = $this->get('/api/calendar.ics?token=calendar-feed-secret');

        $response->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $response->headers->get('Content-Type'));

        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString('TZID:Asia/Jakarta', $body);
        $this->assertStringContainsString('SUMMARY:[Tugas Kuliah] Submit Tugas Jarkom', $body);
        $this->assertStringNotContainsString('Tugas Sudah Selesai', $body);
        $this->assertStringContainsString('SUMMARY:[Kuliah] Keamanan Informasi', $body);
        $this->assertStringContainsString('RRULE:FREQ=WEEKLY;BYDAY=WE', $body);
        $this->assertStringContainsString('LOCATION:Gedung B 401', $body);
        $this->assertStringNotContainsString('Jadwal Nonaktif', $body);
        $this->assertStringContainsString('END:VCALENDAR', $body);

        $parsed = app(IcsSyncService::class)->parseEvents($body);
        $this->assertCount(2, $parsed);
    }
}
