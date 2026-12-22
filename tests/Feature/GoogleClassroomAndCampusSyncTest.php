<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Services\GoogleClassroomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleClassroomAndCampusSyncTest extends TestCase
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
            'services.google_classroom.client_id' => 'google-client-id',
            'services.google_classroom.client_secret' => 'google-client-secret',
            'services.google_classroom.refresh_token' => 'google-refresh-token',
        ]);
    }

    public function test_google_classroom_sync_skips_when_credentials_missing(): void
    {
        config(['services.google_classroom.refresh_token' => '']);
        Http::fake();

        $result = app(GoogleClassroomService::class)->sync();

        $this->assertFalse($result['configured']);
        Http::assertNothingSent();
    }

    public function test_google_classroom_sync_imports_unsubmitted_tasks_with_due_date(): void
    {
        Task::factory()->create([
            'external_uid' => 'gcr_cw-2',
            'title' => '[Basis Data] Latihan SQL',
            'source' => Task::SOURCE_KULIAH,
            'status' => Task::STATUS_PENDING,
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
            ], 200),
            'classroom.googleapis.com/v1/courses?*' => Http::response([
                'courses' => [
                    ['id' => 'course-1', 'name' => 'Basis Data'],
                ],
            ], 200),
            'classroom.googleapis.com/v1/courses/course-1/courseWork?*' => Http::response([
                'courseWork' => [
                    [
                        'id' => 'cw-1',
                        'title' => 'Tugas Normalisasi',
                        'alternateLink' => 'https://classroom.google.com/c/1/a/1',
                        'dueDate' => ['year' => 2026, 'month' => 12, 'day' => 26],
                        'dueTime' => ['hours' => 16, 'minutes' => 59],
                    ],
                    [
                        'id' => 'cw-2',
                        'title' => 'Latihan SQL',
                        'dueDate' => ['year' => 2026, 'month' => 12, 'day' => 27],
                    ],
                    [
                        'id' => 'cw-3',
                        'title' => 'Materi Bacaan Tanpa Deadline',
                    ],
                ],
            ], 200),
            'classroom.googleapis.com/v1/courses/course-1/courseWork/-/studentSubmissions?*' => Http::response([
                'studentSubmissions' => [
                    ['courseWorkId' => 'cw-1', 'state' => 'CREATED'],
                    ['courseWorkId' => 'cw-2', 'state' => 'TURNED_IN'],
                ],
            ], 200),
        ]);

        $result = app(GoogleClassroomService::class)->sync();

        $this->assertTrue($result['configured']);
        $this->assertSame(1, $result['courses']);
        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(2, $result['skipped']);

        $imported = Task::query()->where('external_uid', 'gcr_cw-1')->firstOrFail();
        $this->assertSame('[Basis Data] Tugas Normalisasi', $imported->title);
        $this->assertSame(Task::SOURCE_KULIAH, $imported->source);
        $this->assertSame(Task::STATUS_PENDING, $imported->status);
        $this->assertSame('2026-12-26 23:59', $imported->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('https://classroom.google.com/c/1/a/1', $imported->link);

        // Turned in assignment should mark existing pending gcr_cw-2 as done
        $this->assertSame(Task::STATUS_DONE, Task::query()->where('external_uid', 'gcr_cw-2')->value('status'));
        $this->assertDatabaseMissing('tasks', ['external_uid' => 'gcr_cw-3']);
    }

    public function test_morning_cron_and_telegram_sync_trigger_google_classroom_sync(): void
    {
        $tomorrowUtc = now('Asia/Jakarta')->addDay()->setTime(23, 59)->utc();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
            'classroom.googleapis.com/v1/courses?*' => Http::response([
                'courses' => [['id' => 'c1', 'name' => 'Pemrograman']],
            ], 200),
            'classroom.googleapis.com/v1/courses/c1/courseWork?*' => Http::response([
                'courseWork' => [[
                    'id' => 'cw-99',
                    'title' => 'Project Akhir',
                    'dueDate' => [
                        'year' => $tomorrowUtc->year,
                        'month' => $tomorrowUtc->month,
                        'day' => $tomorrowUtc->day,
                    ],
                    'dueTime' => [
                        'hours' => $tomorrowUtc->hour,
                        'minutes' => $tomorrowUtc->minute,
                    ],
                ]],
            ], 200),
            'classroom.googleapis.com/v1/courses/c1/courseWork/-/studentSubmissions?*' => Http::response([
                'studentSubmissions' => [['courseWorkId' => 'cw-99', 'state' => 'NEW']],
            ], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=morning')
            ->assertOk()
            ->assertJsonPath('gcr_sync.created', 1)
            ->assertJsonPath('tasks_briefed', 1);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '999888777'],
                'text' => '/sync',
            ],
        ])->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org')
            && str_contains((string) ($request['text'] ?? ''), 'Sync Google Classroom'));
        $this->assertDatabaseHas('tasks', ['external_uid' => 'gcr_cw-99', 'source' => Task::SOURCE_KULIAH]);
    }

    public function test_campus_tasks_sync_endpoint_validates_secret_and_upserts_tasks(): void
    {
        $payload = [
            [
                'external_uid' => 'campus_abc123',
                'title' => 'Kuis Sistem Operasi',
                'deadline' => '2026-12-28 21:00',
                'link' => 'https://portal.kampus.ac.id/tugas/abc123',
            ],
            [
                'external_uid' => 'campus_def456',
                'title' => 'Makalah Jaringan',
                'deadline' => '2026-12-30 23:59',
                'link' => null,
            ],
        ];

        $this->postJson('/api/tasks/sync', $payload)->assertStatus(403);
        $this->postJson('/api/tasks/sync', $payload, ['X-Cron-Secret' => 'wrong'])->assertStatus(403);

        $this->postJson('/api/tasks/sync', $payload, ['X-Cron-Secret' => 'super-secret-cron-token'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'received' => 2,
                'created' => 2,
                'updated' => 0,
            ]);

        $task = Task::query()->where('external_uid', 'campus_abc123')->firstOrFail();
        $this->assertSame(Task::SOURCE_KULIAH, $task->source);
        $this->assertSame('2026-12-28 21:00', $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'));

        // Preserves done status on re-sync
        $task->update(['status' => Task::STATUS_DONE]);
        $payload[0]['title'] = 'Kuis Sistem Operasi (Revisi)';

        $this->postJson('/api/tasks/sync', $payload, ['X-Cron-Secret' => 'super-secret-cron-token'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'received' => 2,
                'created' => 0,
                'updated' => 2,
            ]);

        $task->refresh();
        $this->assertSame('Kuis Sistem Operasi (Revisi)', $task->title);
        $this->assertSame(Task::STATUS_DONE, $task->status);
    }
}
