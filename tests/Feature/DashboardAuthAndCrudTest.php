<?php

namespace Tests\Feature;

use App\Models\BettaSchedule;
use App\Models\ClassSchedule;
use App\Models\Note;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        foreach (['tasks', 'schedules', 'betta', 'cashflows', 'trades', 'notes'] as $tab) {
            $this->withSession($session)->get("/dashboard?tab={$tab}")->assertOk();
        }
    }
}
