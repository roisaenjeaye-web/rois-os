<?php

namespace Tests\Feature;

use App\Models\CourseAttendance;
use App\Models\Goal;
use App\Models\LifestyleLog;
use App\Models\TradeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoalsAndDeepSeekCoachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.rois.owner_email' => 'owner@rois-os.local',
            'services.rois.owner_password' => 'secret-pass-123',
            'services.deepseek.api_key' => 'sk-direct-deepseek-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com/v1',
            'services.deepseek.model' => 'deepseek-chat',
            'services.openrouter.api_key' => '',
        ]);
    }

    public function test_goal_telegram_commands_create_increment_and_complete_goals(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->postOwnerMessage('/goal baru uang | Dana Darurat | 1jt | Rp')->assertOk();
        $this->postOwnerMessage('/goal baru ilmu | System Design | 10 | jam')->assertOk();

        $financeGoal = Goal::query()->where('category', Goal::CATEGORY_FINANCE)->firstOrFail();
        $knowledgeGoal = Goal::query()->where('category', Goal::CATEGORY_KNOWLEDGE)->firstOrFail();

        $this->assertSame(1000000, $financeGoal->target_value);
        $this->assertSame(10, $knowledgeGoal->target_value);

        $this->postOwnerMessage("/goal + {$financeGoal->id} 250rb")->assertOk();
        $this->assertSame(250000, $financeGoal->fresh()->current_value);
        $this->assertSame(Goal::STATUS_ACTIVE, $financeGoal->fresh()->status);

        $this->postOwnerMessage("/goal + {$knowledgeGoal->id} 10")->assertOk();
        $this->assertSame(Goal::STATUS_COMPLETED, $knowledgeGoal->fresh()->status);

        $this->postOwnerMessage('/goal')->assertOk();
        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'Dana Darurat')
            && str_contains((string) ($request['text'] ?? ''), '25.0%'));
    }

    public function test_direct_deepseek_key_handles_free_text_goal_lifestyle_trade_and_attendance(): void
    {
        $goal = Goal::factory()->create([
            'category' => Goal::CATEGORY_FINANCE,
            'title' => 'Investasi Emas',
            'target_value' => 5000000,
            'current_value' => 1000000,
            'unit' => 'Rp',
            'status' => Goal::STATUS_ACTIVE,
        ]);

        Http::fake([
            'api.deepseek.com/*' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'goal_progress',
                                'goal_category' => 'finance',
                                'goal_title' => 'Investasi Emas',
                                'delta' => 500000,
                                'target_value' => 5000000,
                                'unit' => 'Rp',
                                'notes' => 'Nabung mingguan',
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'lifestyle',
                                'category' => 'workout',
                                'activity' => 'Gym Pull Day',
                                'duration_minutes' => 55,
                                'notes' => null,
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'trade',
                                'result' => 'win',
                                'pnl_amount' => 85.5,
                                'notes' => 'NY session breakout',
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'type' => 'attendance',
                                'status' => 'hadir',
                                'course_name' => 'Pemrograman Web',
                                'notes' => null,
                            ]),
                        ],
                    ]],
                ], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postOwnerMessage('barusan nabung 500rb ke investasi emas')->assertOk();
        $this->postOwnerMessage('habis gym pull day 55 menit')->assertOk();
        $this->postOwnerMessage('barusan xauusd win 85.5')->assertOk();
        $this->postOwnerMessage('tadi absen hadir pemrograman web')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.deepseek.com/v1/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-direct-deepseek-key'));

        $this->assertSame(1500000, $goal->fresh()->current_value);
        $this->assertDatabaseHas('lifestyle_logs', [
            'category' => LifestyleLog::CATEGORY_WORKOUT,
            'activity' => 'Gym Pull Day',
            'duration_minutes' => 55,
        ]);
        $this->assertDatabaseHas('trade_logs', [
            'result' => TradeLog::RESULT_WIN,
            'pnl_amount' => 85.50,
        ]);
        $this->assertDatabaseHas('course_attendances', [
            'course_name' => 'Pemrograman Web',
            'status' => CourseAttendance::STATUS_HADIR,
        ]);
    }

    public function test_tanya_command_and_dashboard_ai_coach_use_live_context(): void
    {
        Goal::factory()->create([
            'category' => Goal::CATEGORY_KNOWLEDGE,
            'title' => 'Selesaikan Kursus Deep Learning',
            'target_value' => 20,
            'current_value' => 8,
            'unit' => 'modul',
        ]);

        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => 'Progres kursus Deep Learning sudah 40%. Pertahankan konsistensi 2 modul per hari!',
                    ],
                ]],
            ], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postOwnerMessage('/tanya evaluasi progres ilmu minggu ini')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.deepseek.com')
            && str_contains((string) data_get($request->data(), 'messages.0.content', ''), 'Selesaikan Kursus Deep Learning'));

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org')
            && str_contains((string) ($request['text'] ?? ''), 'DeepSeek AI Coach')
            && str_contains((string) ($request['text'] ?? ''), '40%'));

        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $this->withSession($session)
            ->post('/dashboard/ai-coach', ['question' => 'Saran fokus minggu ini?'])
            ->assertRedirect('/dashboard?tab=goals')
            ->assertSessionHas('ai_reply');
    }

    public function test_dashboard_goals_tab_and_crud_operations(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $this->withSession($session)->post('/dashboard/goals', [
            'category' => Goal::CATEGORY_FINANCE,
            'title' => 'Modal Trading & Investasi',
            'target_value' => 5000000,
            'current_value' => 1000000,
            'unit' => 'Rp',
        ])->assertRedirect('/dashboard?tab=goals');

        $goal = Goal::query()->firstOrFail();

        $this->withSession($session)
            ->patch("/dashboard/goals/{$goal->id}/progress", ['delta' => 1500000])
            ->assertRedirect('/dashboard?tab=goals');

        $this->assertSame(2500000, $goal->fresh()->current_value);

        $this->withSession($session)
            ->get('/dashboard?tab=goals')
            ->assertOk()
            ->assertSee('Modal Trading &amp; Investasi', false)
            ->assertSee('50%');

        $this->withSession($session)->delete("/dashboard/goals/{$goal->id}")->assertRedirect('/dashboard?tab=goals');
        $this->assertDatabaseCount('goals', 0);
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
