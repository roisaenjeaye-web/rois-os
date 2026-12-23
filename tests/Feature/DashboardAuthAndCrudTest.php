<?php

namespace Tests\Feature;

use App\Models\BettaSchedule;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\Note;
use App\Models\Task;
use App\Services\BudgetService;
use App\Services\StudentLifeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardAuthAndCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rois.owner_email' => 'owner@rois-os.local',
            'services.rois.owner_password' => 'secret-pass-123',
        ]);
    }

    public function test_unauthenticated_dashboard_redirects_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/dashboard/tasks', ['title' => 'Nope'])->assertRedirect('/login');
    }

    public function test_owner_login_and_logout_flow(): void
    {
        $this->post('/login', [
            'email' => 'owner@rois-os.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'owner@rois-os.local',
            'password' => 'secret-pass-123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Saldo Cashflow');

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_owner_can_crud_all_six_dashboard_modules(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        // Tasks
        $this->withSession($session)->post('/dashboard/tasks', [
            'title' => 'Tugas Dashboard',
            'source' => 'kuliah',
            'deadline' => '2026-12-28T23:59',
        ])->assertRedirect('/dashboard?tab=tasks');

        $task = Task::query()->firstOrFail();
        $this->withSession($session)->patch("/dashboard/tasks/{$task->id}/toggle")->assertRedirect('/dashboard?tab=tasks');
        $this->assertSame(Task::STATUS_DONE, $task->fresh()->status);
        $this->withSession($session)->delete("/dashboard/tasks/{$task->id}")->assertRedirect('/dashboard?tab=tasks');
        $this->assertDatabaseCount('tasks', 0);

        // Class Schedules
        $this->withSession($session)->post('/dashboard/schedules', [
            'day_of_week' => 'tuesday',
            'course_name' => 'Jaringan Komputer',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_or_link' => 'R.204',
        ])->assertRedirect('/dashboard?tab=schedules');

        $schedule = ClassSchedule::query()->firstOrFail();
        $this->withSession($session)->patch("/dashboard/schedules/{$schedule->id}/toggle")->assertRedirect('/dashboard?tab=schedules');
        $this->assertFalse($schedule->fresh()->is_active);
        $this->withSession($session)->delete("/dashboard/schedules/{$schedule->id}")->assertRedirect('/dashboard?tab=schedules');

        // Betta Schedules
        $this->withSession($session)->post('/dashboard/betta', [
            'tank_name' => 'Tank Crowntail',
            'activity' => 'ganti_air',
            'schedule_type' => 'interval',
            'schedule_value' => '3',
        ])->assertRedirect('/dashboard?tab=betta');

        $betta = BettaSchedule::query()->firstOrFail();
        $this->withSession($session)->patch("/dashboard/betta/{$betta->id}/done")->assertRedirect('/dashboard?tab=betta');
        $this->assertNotNull($betta->fresh()->last_done_at);

        // Cashflows
        $this->withSession($session)->post('/dashboard/cashflows', [
            'type' => 'income',
            'category' => 'Beasiswa',
            'amount' => 1500000,
        ])->assertRedirect('/dashboard?tab=cashflows');
        $this->assertDatabaseHas('cashflows', ['category' => 'Beasiswa', 'amount' => 1500000]);

        // Trade Logs
        $this->withSession($session)->post('/dashboard/trades', [
            'pair' => 'xauusd',
            'result' => 'loss',
            'pnl_amount' => '15.25',
            'notes' => 'Fakeout',
        ])->assertRedirect('/dashboard?tab=trades');
        $this->assertDatabaseHas('trade_logs', ['pair' => 'XAUUSD', 'result' => 'loss', 'pnl_amount' => -15.25]);

        // Notes
        $this->withSession($session)->post('/dashboard/notes', [
            'title' => 'Ringkasan',
            'content' => 'TiDB pakai port 4000',
            'tags' => 'db,vercel',
        ])->assertRedirect('/dashboard?tab=notes');

        $note = Note::query()->firstOrFail();
        $this->withSession($session)->put("/dashboard/notes/{$note->id}", [
            'title' => 'Ringkasan SSL',
            'content' => 'TiDB pakai port 4000 dan TLS',
            'tags' => 'db,tidb',
        ])->assertRedirect('/dashboard?tab=notes');
        $this->assertSame('Ringkasan SSL', $note->fresh()->title);

        foreach (['overview', 'input', 'tasks', 'schedules', 'betta', 'cashflows', 'trades', 'notes'] as $tab) {
            $this->withSession($session)->get("/dashboard?tab={$tab}")->assertOk();
        }
    }

    public function test_dashboard_separates_clean_view_from_input_center_and_renders_animated_sidebar(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        // Default overview displays view-only cards + smooth collapsible sidebar
        $this->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Overview')
            ->assertSee('appSidebar')
            ->assertSee('toggleDesktopSidebar')
            ->assertSee('toggleMobileSidebar')
            ->assertSee('Kuliah Hari Ini')
            ->assertSee('Tugas Pending Terdekat')
            ->assertDontSee('Tambah Tugas, Janji, atau Agenda Urgent')
            ->assertDontSee('Catat Transaksi Cashflow');

        // Display views remain free of creation forms
        $this->withSession($session)
            ->get('/dashboard?tab=tasks')
            ->assertOk()
            ->assertDontSee('Tambah Tugas, Janji, atau Agenda Urgent');

        $this->withSession($session)
            ->get('/dashboard?tab=cashflows')
            ->assertOk()
            ->assertDontSee('Catat Transaksi Cashflow');

        // Dedicated Input Center renders separated forms and preserves input redirect when submitted from UI
        $this->withSession($session)
            ->get('/dashboard?tab=input&section=tasks')
            ->assertOk()
            ->assertSee('Input Center')
            ->assertSee('Tambah Tugas, Janji, atau Agenda Urgent')
            ->assertSee('Catat Transaksi Cashflow');

        $this->withSession($session)
            ->post('/dashboard/tasks', [
                'title' => 'Input Dari Hub',
                'source' => 'pribadi',
                'deadline' => '2026-12-29T20:00',
                'redirect_tab' => 'input',
                'redirect_section' => 'tasks',
            ])
            ->assertRedirect('/dashboard?tab=input&section=tasks')
            ->assertSessionHas('view_tab', 'tasks');
    }

    public function test_login_and_dashboard_render_calm_light_and_dark_theme_system(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        $this->get('/login')
            ->assertOk()
            ->assertSee('toggleRoisTheme()')
            ->assertSee('rois_theme');

        $this->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('themeToggleBtn')
            ->assertSee('toggleRoisTheme()')
            ->assertSee('--nv-bg')
            ->assertSee('html.dark');
    }

    public function test_overview_renders_daily_momentum_streak_focus_timer_and_command_palette(): void
    {
        $now = Carbon::create(2026, 12, 23, 9, 30, 0, 'Asia/Jakarta');
        $this->travelTo($now);

        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Sarapan',
            'amount' => 15000,
            'logged_at' => $now->copy()->subDay()->setTime(8, 0),
        ]);

        Cashflow::factory()->create([
            'type' => Cashflow::TYPE_EXPENSE,
            'category' => 'Kopi',
            'amount' => 20000,
            'logged_at' => $now->copy()->setTime(8, 30),
        ]);

        Task::factory()->create([
            'title' => 'Review Proposal Skripsi',
            'source' => Task::SOURCE_KULIAH,
            'deadline' => $now->copy()->addHours(4),
            'status' => Task::STATUS_PENDING,
        ]);

        $engagement = app(StudentLifeService::class)
            ->getEngagementSummary($now, 0, 0, true);

        $this->assertSame('Selamat Pagi, Rois', $engagement['greeting']);
        $this->assertSame(2, $engagement['streak_days']);
        $this->assertSame(100, $engagement['daily_score']);
        $this->assertCount(14, $engagement['heatmap_14d']);

        $this->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Selamat Pagi, Rois')
            ->assertSee('2 Hari Streak Aktif')
            ->assertSee('Skor Hari Ini')
            ->assertSee('dailyScoreRing')
            ->assertSee('Review Proposal Skripsi')
            ->assertSee('heroLiveCountdownPill')
            ->assertSee('Konsistensi 14 Hari')
            ->assertSee('Mode Fokus')
            ->assertSee('focusTimerDisplay')
            ->assertSee('commandPaletteModal')
            ->assertSee('spawnCompletionSparkle')
            ->assertSee('nvConfirmModal')
            ->assertSee('nvToastContainer')
            ->assertSee('nv-hero-card')
            ->assertSee('cfSparkGrad');

        $this->withSession($session)
            ->get('/dashboard?tab=tasks')
            ->assertOk()
            ->assertSee('filterTaskRows')
            ->assertSee('data-confirm=')
            ->assertDontSee('return confirm(');

        $this->withSession($session)
            ->get('/dashboard?tab=attendance')
            ->assertOk()
            ->assertSee('Matriks Kehadiran 15 Pertemuan');

        $this->withSession($session)
            ->get('/dashboard?tab=notes')
            ->assertOk()
            ->assertSee('filterNotesByTag');
    }

    public function test_budget_usage_cache_hits_on_repeated_reads_and_invalidates_on_cashflow_change(): void
    {
        Cache::store('array')->flush();
        $now = Carbon::create(2026, 12, 23, 14, 0, 0, 'Asia/Jakarta');

        Cashflow::query()->create([
            'type' => 'expense',
            'category' => 'Kopi',
            'amount' => 45000,
            'logged_at' => $now,
        ]);

        $budget = app(BudgetService::class);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $first = $budget->getUsageSummary($now);
        $firstQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $second = $budget->getUsageSummary($now);
        $secondQueries = count(DB::getQueryLog());

        $this->assertGreaterThan(0, $firstQueries);
        $this->assertSame(0, $secondQueries);
        $this->assertSame(45000, $first['daily']['spent']);
        $this->assertSame($first, $second);

        Cashflow::query()->create([
            'type' => 'expense',
            'category' => 'Makan',
            'amount' => 15000,
            'logged_at' => $now,
        ]);

        $third = $budget->getUsageSummary($now);
        DB::disableQueryLog();

        $this->assertSame(60000, $third['daily']['spent']);
    }

    public function test_dashboard_tab_lazy_loading_skips_off_tab_payloads_and_keeps_sidebar_counts(): void
    {
        $session = ['rois_owner_authenticated' => true, 'rois_owner_email' => 'owner@rois-os.local'];

        Note::query()->create(['title' => 'Note 1', 'content' => 'Isi 1']);
        Note::query()->create(['title' => 'Note 2', 'content' => 'Isi 2']);
        Task::factory()->create([
            'title' => 'Tugas Lazy Check',
            'source' => Task::SOURCE_PRIBADI,
            'deadline' => now('Asia/Jakarta')->addDays(2),
            'status' => Task::STATUS_PENDING,
        ]);
        ClassSchedule::query()->create([
            'day_of_week' => 'monday',
            'course_name' => 'Pemrograman Web',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'is_active' => true,
        ]);
        Cashflow::query()->create([
            'type' => 'income',
            'category' => 'Freelance',
            'amount' => 200000,
            'logged_at' => now('Asia/Jakarta'),
        ]);

        $this->withSession($session)
            ->get('/dashboard?tab=notes')
            ->assertOk()
            ->assertViewHas('cashflowAnalytics', null)
            ->assertViewHas('calendarShareInitial', null)
            ->assertViewHas('engagement', null)
            ->assertViewHas('taskCountdowns', [])
            ->assertViewHas('notesCount', 2)
            ->assertViewHas('todayStats', fn (array $stats): bool => $stats['pending_tasks'] === 1 && $stats['active_schedules'] === 1)
            ->assertViewHas('cashflowSummary', fn (array $summary): bool => $summary['total_count'] === 1 && $summary['balance']['net'] === 200000);

        $this->withSession($session)
            ->get('/dashboard?tab=overview')
            ->assertOk()
            ->assertViewHas('cashflowAnalytics', fn ($analytics): bool => is_array($analytics))
            ->assertViewHas('engagement', fn ($engagement): bool => is_array($engagement));
    }
}
