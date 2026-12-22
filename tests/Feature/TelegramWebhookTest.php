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

class TelegramWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.openrouter.api_key' => 'test-openrouter-key',
            'services.openrouter.model' => 'deepseek/deepseek-chat',
            'services.rois.campus_ics_url' => 'https://lms.kampus.test/calendar.ics',
        ]);
    }

    public function test_rejects_non_owner_chat_id_with_200_and_zero_processing(): void
    {
        Http::fake();

        $response = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '111222333'],
                'text' => '/tugas Hack Database | 2026-12-25 23:59',
            ],
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'ignored' => true]);
        $this->assertDatabaseCount('tasks', 0);
        Http::assertNothingSent();
    }

    public function test_start_and_help_commands_send_command_reference(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->postOwnerMessage('/start')->assertOk();
        $this->postOwnerMessage('/help')->assertOk();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], '/jadwal')
            && str_contains((string) $request['text'], '/cupang')
            && str_contains((string) $request['text'], '/trade'));
    }

    public function test_jadwal_command_shows_class_schedules_for_requested_day(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        ClassSchedule::factory()->create([
            'day_of_week' => 'monday',
            'course_name' => 'Kecerdasan Buatan',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'room_or_link' => 'Lab AI 2',
            'is_active' => true,
        ]);

        ClassSchedule::factory()->create([
            'day_of_week' => 'monday',
            'course_name' => 'Matkul Nonaktif',
            'is_active' => false,
        ]);

        $this->postOwnerMessage('/jadwal senin')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], 'Kecerdasan Buatan')
            && str_contains((string) $request['text'], 'Lab AI 2')
            && ! str_contains((string) $request['text'], 'Matkul Nonaktif'));
    }

    public function test_tugas_list_and_edit_commands_manage_tasks_without_ai(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->postOwnerMessage('/tugas Makalah Sistem Terdistribusi | 2026-12-26 23:59')->assertOk();

        $task = Task::query()->firstOrFail();
        $this->assertSame('Makalah Sistem Terdistribusi', $task->title);
        $this->assertSame(Task::STATUS_PENDING, $task->status);
        $this->assertSame('2026-12-26 23:59', $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'));

        $this->postOwnerMessage('/list')->assertOk();

        Http::assertSent(function (Request $request) use ($task): bool {
            $keyboard = data_get($request->data(), 'reply_markup.inline_keyboard.0', []);

            return count($keyboard) === 2
                && ($keyboard[0]['callback_data'] ?? null) === "done_task:{$task->id}"
                && ($keyboard[1]['callback_data'] ?? null) === "del_task:{$task->id}";
        });

        $task->update(['reminded_level' => 2]);
        $this->postOwnerMessage("/edit {$task->id} 2026-12-30 18:00")->assertOk();

        $task->refresh();
        $this->assertSame('2026-12-30 18:00', $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame(0, $task->reminded_level);
    }

    public function test_cupang_command_shows_due_schedules_with_inline_button(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $dueBetta = BettaSchedule::factory()->create([
            'tank_name' => 'Tank Halfmoon',
            'activity' => 'ganti_air',
            'schedule_type' => 'interval',
            'schedule_value' => '3',
            'last_done_at' => now('Asia/Jakarta')->subDays(3),
            'is_active' => true,
        ]);

        BettaSchedule::factory()->create([
            'tank_name' => 'Tank Plakat',
            'activity' => 'puasa',
            'schedule_type' => 'interval',
            'schedule_value' => '3',
            'last_done_at' => now('Asia/Jakarta')->subDay(),
            'is_active' => true,
        ]);

        $this->postOwnerMessage('/cupang')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], 'Tank Halfmoon')
            && ! str_contains((string) $request['text'], 'Tank Plakat')
            && data_get($request->data(), 'reply_markup.inline_keyboard.0.0.callback_data') === "done_betta:{$dueBetta->id}");
    }

    public function test_catat_trade_note_and_cari_commands(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->postOwnerMessage('/catat keluar 25rb Makan Ayam Bakar')->assertOk();
        $this->postOwnerMessage('/catat masuk 500000 Freelance Web')->assertOk();

        $this->assertDatabaseHas('cashflows', [
            'type' => Cashflow::TYPE_EXPENSE,
            'amount' => 25000,
            'category' => 'Makan',
            'notes' => 'Ayam Bakar',
        ]);
        $this->assertDatabaseHas('cashflows', [
            'type' => Cashflow::TYPE_INCOME,
            'amount' => 500000,
            'category' => 'Freelance',
        ]);

        $this->postOwnerMessage('/trade win 75.50 London breakout')->assertOk();
        $this->postOwnerMessage('/trade loss 30 Kena SL')->assertOk();

        $this->assertDatabaseHas('trade_logs', [
            'pair' => 'XAUUSD',
            'result' => TradeLog::RESULT_WIN,
            'pnl_amount' => 75.50,
        ]);
        $this->assertDatabaseHas('trade_logs', [
            'pair' => 'XAUUSD',
            'result' => TradeLog::RESULT_LOSS,
            'pnl_amount' => -30.00,
        ]);

        $this->postOwnerMessage('/note Ide Skripsi | Integrasi AI dan #laravel untuk #kampus')->assertOk();
        $this->assertDatabaseHas('notes', [
            'title' => 'Ide Skripsi',
            'tags' => 'laravel,kampus',
        ]);

        Task::factory()->create(['title' => 'Review Skripsi Bab 1']);
        $this->postOwnerMessage('/cari Skripsi')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], 'Hasil Pencarian')
            && str_contains((string) $request['text'], 'Ide Skripsi')
            && str_contains((string) $request['text'], 'Review Skripsi Bab 1'));
    }

    public function test_sync_command_imports_ics_events_idempotently(): void
    {
        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:lms-event-101',
            'SUMMARY:Quiz Basis Data',
            'DTEND:20261228T165900Z',
            'DESCRIPTION:Kumpul di https://lms.kampus.test/quiz/101',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        Http::fake([
            'lms.kampus.test/*' => Http::response($ics, 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postOwnerMessage('/sync')->assertOk();

        $task = Task::query()->where('external_uid', 'lms-event-101')->firstOrFail();
        $this->assertSame('Quiz Basis Data', $task->title);
        $this->assertSame(Task::SOURCE_KULIAH, $task->source);
        $this->assertSame('2026-12-28 23:59', $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('https://lms.kampus.test/quiz/101', $task->link);

        // Mark done, sync again -> must remain done and not duplicate
        $task->update(['status' => Task::STATUS_DONE]);
        $this->postOwnerMessage('/sync')->assertOk();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertSame(Task::STATUS_DONE, $task->fresh()->status);
    }

    public function test_free_text_fallback_calls_deepseek_and_routes_to_correct_table(): void
    {
        Http::fake([
            'openrouter.ai/*' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'task',
                                'title' => 'Submit Laporan Praktikum',
                                'source' => 'kuliah',
                                'deadline' => '2026-12-25 21:00',
                                'link' => null,
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'cashflow',
                                'cashflow_type' => 'expense',
                                'amount' => 35000,
                                'category' => 'Kopi',
                                'notes' => 'Beli kopi susu',
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'note',
                                'title' => 'Catatan Trading',
                                'content' => 'Hindari entry saat news NFP',
                                'tags' => 'trading,xauusd',
                            ]),
                        ],
                    ]],
                ], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postOwnerMessage('ingetin submit laporan praktikum tgl 25 desember jam 9 malam')->assertOk();
        $this->postOwnerMessage('barusan beli kopi susu 35rb')->assertOk();
        $this->postOwnerMessage('catat insight jangan entry pas NFP')->assertOk();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Submit Laporan Praktikum',
            'source' => 'kuliah',
        ]);
        $this->assertDatabaseHas('cashflows', [
            'type' => 'expense',
            'amount' => 35000,
            'category' => 'Kopi',
        ]);
        $this->assertDatabaseHas('notes', [
            'title' => 'Catatan Trading',
            'tags' => 'trading,xauusd',
        ]);
    }

    public function test_inline_callback_queries_update_tasks_and_betta_schedules(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $taskDone = Task::factory()->create(['title' => 'Tugas A', 'status' => Task::STATUS_PENDING]);
        $taskDelete = Task::factory()->create(['title' => 'Tugas B', 'status' => Task::STATUS_PENDING]);
        $betta = BettaSchedule::factory()->create([
            'tank_name' => 'Tank Koi',
            'activity' => 'ganti_air',
            'last_done_at' => null,
        ]);

        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'cb-1',
                'data' => "done_task:{$taskDone->id}",
                'from' => ['id' => '999888777'],
                'message' => [
                    'message_id' => 55,
                    'chat' => ['id' => '999888777'],
                    'text' => 'Daftar Tugas Pending',
                ],
            ],
        ])->assertOk();

        $this->assertSame(Task::STATUS_DONE, $taskDone->fresh()->status);

        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'cb-2',
                'data' => "del_task:{$taskDelete->id}",
                'from' => ['id' => '999888777'],
                'message' => [
                    'message_id' => 55,
                    'chat' => ['id' => '999888777'],
                    'text' => 'Daftar Tugas Pending',
                ],
            ],
        ])->assertOk();

        $this->assertDatabaseMissing('tasks', ['id' => $taskDelete->id]);

        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'cb-3',
                'data' => "done_betta:{$betta->id}",
                'from' => ['id' => '999888777'],
                'message' => [
                    'message_id' => 56,
                    'chat' => ['id' => '999888777'],
                    'text' => 'Jadwal Perawatan Cupang Hari Ini',
                ],
            ],
        ])->assertOk();

        $this->assertNotNull($betta->fresh()->last_done_at);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/answerCallbackQuery'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/editMessageText'));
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
