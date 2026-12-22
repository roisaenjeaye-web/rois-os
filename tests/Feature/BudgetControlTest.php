<?php

namespace Tests\Feature;

use App\Models\BudgetSetting;
use App\Models\Cashflow;
use App\Services\BudgetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BudgetControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.openrouter.api_key' => 'test-openrouter-key',
            'services.rois.cron_secret' => 'super-secret-cron-token',
            'services.rois.owner_email' => 'owner@rois-os.local',
            'services.rois.owner_password' => 'secret-pass-123',
        ]);
    }

    public function test_setlimit_command_updates_budget_settings(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->postOwnerMessage('/setlimit harian 60000')->assertOk();
        $this->postOwnerMessage('/setlimit mingguan 400rb')->assertOk();
        $this->postOwnerMessage('/setlimit bulanan 2jt')->assertOk();
        $this->postOwnerMessage('/setlimit besar 120000')->assertOk();

        $setting = BudgetSetting::current();
        $this->assertSame(60000, $setting->daily_limit);
        $this->assertSame(400000, $setting->weekly_limit);
        $this->assertSame(2000000, $setting->monthly_limit);
        $this->assertSame(120000, $setting->big_expense_threshold);
    }

    public function test_instant_alerts_trigger_on_80_percent_100_percent_and_big_expense(): void
    {
        BudgetSetting::factory()->create([
            'daily_limit' => 50000,
            'weekly_limit' => 350000,
            'monthly_limit' => 1500000,
            'big_expense_threshold' => 100000,
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
            'openrouter.ai/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'type' => 'cashflow',
                            'cashflow_type' => 'expense',
                            'amount' => 120000,
                            'category' => 'Belanja',
                            'notes' => 'Beli perlengkapan mendadak',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        // 1. 80% warning (40.000 / 50.000 = 80%)
        $this->postOwnerMessage('/catat keluar 40000 Makan Siang')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org')
            && str_contains((string) ($request['text'] ?? ''), 'Limit Harian Hampir Habis (80.0%)'));

        // 2. Free text AI big expense (120.000 >= 100.000) AND exceeds daily limit (160.000 / 50.000)
        $this->postOwnerMessage('barusan beli perlengkapan mendadak 120rb')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.telegram.org')
            && str_contains((string) ($request['text'] ?? ''), 'Pengeluaran besar mendadak Rp 120.000')
            && str_contains((string) ($request['text'] ?? ''), 'Limit Harian JEBOL')
            && str_contains((string) ($request['text'] ?? ''), 'Over: <b>Rp 110.000</b>'));
    }

    public function test_keuangan_and_duit_commands_show_today_transactions_with_time_and_remaining_budgets(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        BudgetSetting::factory()->create([
            'daily_limit' => 50000,
            'weekly_limit' => 350000,
            'monthly_limit' => 1500000,
        ]);

        $today = now('Asia/Jakarta');
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Kopi',
            'amount' => 25000,
            'notes' => 'Americano',
            'logged_at' => $today->copy()->setTime(10, 15),
        ]);

        $this->postOwnerMessage('/keuangan')->assertOk();
        $this->postOwnerMessage('/duit')->assertOk();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), '10:15 WIB')
            && str_contains((string) ($request['text'] ?? ''), 'Rp 25.000')
            && str_contains((string) ($request['text'] ?? ''), 'Kopi — Americano')
            && str_contains((string) ($request['text'] ?? ''), 'Sisa Rp 25.000'));
    }

    public function test_noon_weekly_and_monthly_cron_modes(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        BudgetSetting::factory()->create([
            'daily_limit' => 50000,
            'weekly_limit' => 200000,
            'monthly_limit' => 1000000,
        ]);

        $now = now('Asia/Jakarta');

        // Today morning expense for noon mode
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Sarapan',
            'amount' => 15000,
            'notes' => 'Bubur ayam',
            'logged_at' => $now->copy()->startOfDay()->addHours(1),
        ]);

        // This week expenses for weekly top 3
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Transport',
            'amount' => 90000,
            'logged_at' => $now->copy()->subDays(2),
        ]);
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Makan',
            'amount' => 120000,
            'logged_at' => $now->copy()->subDay(),
        ]);

        // Previous month data for monthly mode
        $prevMonth = $now->copy()->subMonthNoOverflow()->setDay(15);
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_INCOME,
            'category' => 'Gaji',
            'amount' => 2500000,
            'logged_at' => $prevMonth,
        ]);
        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Kos',
            'amount' => 800000,
            'logged_at' => $prevMonth,
        ]);

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=noon')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'noon', 'telegram_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'Cek Budget Siang')
            && str_contains((string) ($request['text'] ?? ''), 'Sarapan — Bubur ayam')
            && str_contains((string) ($request['text'] ?? ''), 'Sisa Jatah Hari Ini: Rp 35.000'));

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=weekly')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'weekly', 'telegram_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'Top Kategori Boros')
            && str_contains((string) ($request['text'] ?? ''), 'Makan — Rp 120.000')
            && str_contains((string) ($request['text'] ?? ''), 'Over Rp'));

        $this->getJson('/api/cron/run?token=super-secret-cron-token&mode=monthly')
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'monthly', 'telegram_sent' => true]);

        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['text'] ?? ''), 'Rekap Bulanan rois-os')
            && str_contains((string) ($request['text'] ?? ''), '2.500.000')
            && str_contains((string) ($request['text'] ?? ''), '800.000')
            && str_contains((string) ($request['text'] ?? ''), 'Kos — <b>Rp 800.000</b>'));
    }

    public function test_dashboard_cashflow_tab_renders_progress_bars_and_updates_budget_settings(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        BudgetSetting::factory()->create([
            'daily_limit' => 50000,
            'weekly_limit' => 350000,
            'monthly_limit' => 1500000,
            'big_expense_threshold' => 100000,
        ]);

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Kopi',
            'amount' => 45000,
            'logged_at' => now('Asia/Jakarta'),
        ]);

        $this->withSession($session)
            ->get('/dashboard?tab=cashflows')
            ->assertOk()
            ->assertSee('Budget Control &amp; Anti-Boros', false)
            ->assertSee('Limit Harian')
            ->assertSee('90%');

        $this->withSession($session)
            ->put('/dashboard/budget-settings', [
                'daily_limit' => 75000,
                'weekly_limit' => 500000,
                'monthly_limit' => 2000000,
                'big_expense_threshold' => 150000,
            ])
            ->assertRedirect('/dashboard?tab=cashflows');

        $setting = BudgetSetting::current();
        $this->assertSame(75000, $setting->daily_limit);
        $this->assertSame(500000, $setting->weekly_limit);
        $this->assertSame(2000000, $setting->monthly_limit);
        $this->assertSame(150000, $setting->big_expense_threshold);
    }

    public function test_cashflow_diagram_and_analytics_stats_compute_series_and_render_on_dashboard(): void
    {
        $now = Carbon::create(2026, 12, 20, 14, 0, 0, 'Asia/Jakarta');
        $this->travelTo($now);

        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_INCOME,
            'category' => 'Gaji',
            'amount' => 500000,
            'logged_at' => $now->copy()->setDay(10)->setTime(9, 0),
        ]);

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Makan',
            'amount' => 150000,
            'logged_at' => $now->copy()->subDay()->setTime(10, 0),
        ]);

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Kopi',
            'amount' => 50000,
            'logged_at' => $now->copy()->setTime(11, 0),
        ]);

        $analytics = app(BudgetService::class)
            ->getCashflowAnalytics(Cashflow::all(), $now);

        $this->assertSame(500000, $analytics['stats']['month_income']);
        $this->assertSame(200000, $analytics['stats']['month_expense']);
        $this->assertSame(300000, $analytics['stats']['month_net']);
        $this->assertEqualsWithDelta(60.0, $analytics['stats']['saving_rate'], 0.1);
        $this->assertSame(10000, $analytics['stats']['avg_daily_expense']);
        $this->assertSame(3, $analytics['stats']['tx_count_month']);
        $this->assertSame(150000, $analytics['stats']['largest_expense']['amount']);
        $this->assertSame('Makan', $analytics['stats']['largest_expense']['category']);
        $this->assertSame('Makan', $analytics['top_categories'][0]['category']);
        $this->assertSame(200000, $analytics['series']['7d']['total_expense']);
        $this->assertSame(500000, $analytics['series']['30d']['total_income']);
        $this->assertSame(500000, $analytics['series']['6m']['total_income']);

        $this->withSession($session)
            ->get('/dashboard?tab=cashflows')
            ->assertOk()
            ->assertSee('Cashflow Diagram')
            ->assertSee('Saving Rate')
            ->assertSee('Rata-rata / Hari')
            ->assertSee('Alokasi Pengeluaran')
            ->assertSee('chart.js@4.4.4/dist/chart.umd.min.js')
            ->assertSee('cashflowDiagramCanvas');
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
