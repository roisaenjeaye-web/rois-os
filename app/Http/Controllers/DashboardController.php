<?php

namespace App\Http\Controllers;

use App\Models\BettaSchedule;
use App\Models\BudgetSetting;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\Note;
use App\Models\Task;
use App\Models\TradeLog;
use App\Services\BudgetService;
use App\Services\CalendarService;
use App\Services\IcsSyncService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    /**
     * @var list<string>
     */
    protected const TABS = ['tasks', 'schedules', 'betta', 'cashflows', 'trades', 'notes', 'calendar'];

    public function index(Request $request, BudgetService $budgetService): View
    {
        $now = now('Asia/Jakarta');
        $activeTab = (string) $request->query('tab', 'tasks');
        if (! in_array($activeTab, self::TABS, true)) {
            $activeTab = 'tasks';
        }

        $weekStart = $now->copy()->startOfWeek();
        $weekEnd = $now->copy()->endOfWeek();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $allCashflows = Cashflow::query()->orderByDesc('logged_at')->orderByDesc('id')->get();
        $cashflowSummary = [
            'balance' => $this->summarizeCashflows($allCashflows),
            'week' => $this->summarizeCashflows(
                $allCashflows->filter(fn (Cashflow $item): bool => $item->logged_at->betweenIncluded($weekStart, $weekEnd))
            ),
            'month' => $this->summarizeCashflows(
                $allCashflows->filter(fn (Cashflow $item): bool => $item->logged_at->betweenIncluded($monthStart, $monthEnd))
            ),
        ];

        $allTrades = TradeLog::query()->orderByDesc('traded_at')->orderByDesc('id')->get();
        $tradeSummary = [
            'week' => $this->summarizeTrades(
                $allTrades->filter(fn (TradeLog $item): bool => $item->traded_at->betweenIncluded($weekStart, $weekEnd))
            ),
            'month' => $this->summarizeTrades(
                $allTrades->filter(fn (TradeLog $item): bool => $item->traded_at->betweenIncluded($monthStart, $monthEnd))
            ),
        ];

        $tasks = Task::query()
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('deadline')
            ->get();

        $dayOrderSql = "CASE day_of_week
            WHEN 'monday' THEN 1
            WHEN 'tuesday' THEN 2
            WHEN 'wednesday' THEN 3
            WHEN 'thursday' THEN 4
            WHEN 'friday' THEN 5
            WHEN 'saturday' THEN 6
            WHEN 'sunday' THEN 7
            ELSE 8 END";

        $schedules = ClassSchedule::query()
            ->orderByRaw($dayOrderSql)
            ->orderBy('start_time')
            ->get();

        $bettaSchedules = BettaSchedule::query()
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        $noteSearch = trim((string) $request->query('q', ''));
        $notes = Note::query()
            ->when($noteSearch !== '', function ($query) use ($noteSearch): void {
                $like = '%'.$noteSearch.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like)
                        ->orWhere('tags', 'like', $like);
                });
            })
            ->latest()
            ->get();

        $todayDay = mb_strtolower($now->englishDayOfWeek);
        $todayStats = [
            'classes_today' => $schedules->where('is_active', true)->where('day_of_week', $todayDay)->count(),
            'betta_due_today' => $bettaSchedules->filter(fn (BettaSchedule $item): bool => $item->isDueOn($now))->count(),
            'pending_tasks' => $tasks->where('status', Task::STATUS_PENDING)->count(),
            'urgent_tasks' => $tasks->where('status', Task::STATUS_PENDING)
                ->filter(fn (Task $t): bool => $t->deadline->lte($now->copy()->addDays(3)->endOfDay()))
                ->count(),
            'today_label' => (ClassSchedule::DAY_LABELS[$todayDay] ?? $todayDay).', '.$now->format('d M Y'),
        ];

        return view('dashboard.index', [
            'activeTab' => $activeTab,
            'now' => $now,
            'todayStats' => $todayStats,
            'cashflowSummary' => $cashflowSummary,
            'tradeSummary' => $tradeSummary,
            'tasks' => $tasks,
            'schedules' => $schedules,
            'bettaSchedules' => $bettaSchedules,
            'cashflows' => $allCashflows,
            'trades' => $allTrades,
            'notes' => $notes,
            'noteSearch' => $noteSearch,
            'icsConfigured' => trim((string) config('services.rois.campus_ics_url')) !== '',
            'budgetUsage' => $budgetService->getUsageSummary($now),
            'calendarIcsUrl' => trim((string) config('services.rois.cron_secret')) !== ''
                ? route('api.calendar.ics', ['token' => (string) config('services.rois.cron_secret')])
                : null,
        ]);
    }

    public function calendarEvents(Request $request, CalendarService $calendar): JsonResponse
    {
        $now = now('Asia/Jakarta');

        try {
            $start = $request->filled('start')
                ? Carbon::parse((string) $request->query('start'), 'Asia/Jakarta')
                : $now->copy()->startOfMonth()->subDays(7);
        } catch (Throwable) {
            $start = $now->copy()->startOfMonth()->subDays(7);
        }

        try {
            $end = $request->filled('end')
                ? Carbon::parse((string) $request->query('end'), 'Asia/Jakarta')
                : $now->copy()->endOfMonth()->addDays(14);
        } catch (Throwable) {
            $end = $now->copy()->endOfMonth()->addDays(14);
        }

        if ($end->lt($start)) {
            $end = $start->copy()->addMonth();
        }

        return response()->json($calendar->getDashboardEvents($start, $end));
    }

    public function syncIcs(IcsSyncService $icsSync): RedirectResponse
    {
        try {
            $result = $icsSync->sync();
            if (! $result['configured']) {
                return $this->redirectTab('tasks', 'error', 'CAMPUS_ICS_URL belum diatur di environment.');
            }

            return $this->redirectTab(
                'tasks',
                'success',
                "Sync ICS selesai: {$result['created']} baru, {$result['updated']} diperbarui."
            );
        } catch (Throwable $exception) {
            return $this->redirectTab('tasks', 'error', 'Gagal sync ICS: '.$exception->getMessage());
        }
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source' => ['required', Rule::in([Task::SOURCE_KULIAH, Task::SOURCE_PRIBADI])],
            'deadline' => ['required', 'date'],
            'link' => ['nullable', 'url', 'max:1000'],
        ]);

        Task::query()->create([
            'title' => $validated['title'],
            'source' => $validated['source'],
            'deadline' => Carbon::parse($validated['deadline'], 'Asia/Jakarta'),
            'status' => Task::STATUS_PENDING,
            'link' => $validated['link'] ?? null,
            'reminded_level' => 0,
        ]);

        return $this->redirectTab('tasks', 'success', 'Tugas baru berhasil ditambahkan.');
    }

    public function updateTask(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source' => ['required', Rule::in([Task::SOURCE_KULIAH, Task::SOURCE_PRIBADI])],
            'deadline' => ['required', 'date'],
            'status' => ['required', Rule::in([Task::STATUS_PENDING, Task::STATUS_DONE])],
            'link' => ['nullable', 'url', 'max:1000'],
        ]);

        $newDeadline = Carbon::parse($validated['deadline'], 'Asia/Jakarta');
        $remindedLevel = $task->reminded_level;
        if ($newDeadline->gt(now('Asia/Jakarta')->addHours(3)) && $task->deadline->ne($newDeadline)) {
            $remindedLevel = 0;
        }

        $task->update([
            'title' => $validated['title'],
            'source' => $validated['source'],
            'deadline' => $newDeadline,
            'status' => $validated['status'],
            'link' => $validated['link'] ?? null,
            'reminded_level' => $remindedLevel,
        ]);

        return $this->redirectTab('tasks', 'success', "Tugas #{$task->id} berhasil diperbarui.");
    }

    public function toggleTask(Request $request, Task $task): RedirectResponse
    {
        $newStatus = $task->status === Task::STATUS_DONE ? Task::STATUS_PENDING : Task::STATUS_DONE;
        $task->update(['status' => $newStatus]);

        return $this->redirectTab(
            $this->resolveRedirectTab($request, 'tasks'),
            'success',
            "Status tugas #{$task->id} diubah ke {$newStatus}."
        );
    }

    public function destroyTask(Task $task): RedirectResponse
    {
        $task->delete();

        return $this->redirectTab('tasks', 'success', 'Tugas berhasil dihapus.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'day_of_week' => ['required', Rule::in(array_keys(ClassSchedule::DAY_LABELS))],
            'course_name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_link' => ['nullable', 'string', 'max:255'],
        ]);

        ClassSchedule::query()->create([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->redirectTab('schedules', 'success', 'Jadwal kuliah berhasil ditambahkan.');
    }

    public function updateSchedule(Request $request, ClassSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'day_of_week' => ['required', Rule::in(array_keys(ClassSchedule::DAY_LABELS))],
            'course_name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_or_link' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule->update([
            ...$validated,
            'is_active' => $request->boolean('is_active', false),
        ]);

        return $this->redirectTab('schedules', 'success', 'Jadwal kuliah berhasil diperbarui.');
    }

    public function toggleSchedule(ClassSchedule $schedule): RedirectResponse
    {
        $schedule->update(['is_active' => ! $schedule->is_active]);

        return $this->redirectTab('schedules', 'success', 'Status aktif jadwal kuliah diperbarui.');
    }

    public function destroySchedule(ClassSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return $this->redirectTab('schedules', 'success', 'Jadwal kuliah berhasil dihapus.');
    }

    public function storeBetta(Request $request): RedirectResponse
    {
        $validated = $this->validateBetta($request);

        BettaSchedule::query()->create([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->redirectTab('betta', 'success', 'Jadwal perawatan cupang berhasil ditambahkan.');
    }

    public function updateBetta(Request $request, BettaSchedule $betta): RedirectResponse
    {
        $validated = $this->validateBetta($request);

        $betta->update([
            ...$validated,
            'is_active' => $request->boolean('is_active', false),
        ]);

        return $this->redirectTab('betta', 'success', 'Jadwal perawatan cupang berhasil diperbarui.');
    }

    public function markDoneBetta(Request $request, BettaSchedule $betta): RedirectResponse
    {
        $betta->update(['last_done_at' => now('Asia/Jakarta')]);

        return $this->redirectTab(
            $this->resolveRedirectTab($request, 'betta'),
            'success',
            "{$betta->tank_name} ({$betta->activityLabel()}) ditandai sudah selesai hari ini."
        );
    }

    public function toggleBetta(BettaSchedule $betta): RedirectResponse
    {
        $betta->update(['is_active' => ! $betta->is_active]);

        return $this->redirectTab('betta', 'success', 'Status jadwal cupang diperbarui.');
    }

    public function destroyBetta(BettaSchedule $betta): RedirectResponse
    {
        $betta->delete();

        return $this->redirectTab('betta', 'success', 'Jadwal perawatan cupang dihapus.');
    }

    public function updateBudgetSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_limit' => ['required', 'integer', 'min:1'],
            'weekly_limit' => ['required', 'integer', 'min:1'],
            'monthly_limit' => ['required', 'integer', 'min:1'],
            'big_expense_threshold' => ['required', 'integer', 'min:1'],
        ]);

        BudgetSetting::current()->update($validated);

        return $this->redirectTab('cashflows', 'success', 'Konfigurasi batas budget berhasil diperbarui.');
    }

    public function storeCashflow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([Cashflow::TYPE_INCOME, Cashflow::TYPE_EXPENSE])],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'logged_at' => ['nullable', 'date'],
        ]);

        Cashflow::query()->create([
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => (int) $validated['amount'],
            'notes' => $validated['notes'] ?? null,
            'logged_at' => ! empty($validated['logged_at'])
                ? Carbon::parse($validated['logged_at'], 'Asia/Jakarta')
                : now('Asia/Jakarta'),
        ]);

        return $this->redirectTab('cashflows', 'success', 'Transaksi cashflow berhasil dicatat.');
    }

    public function updateCashflow(Request $request, Cashflow $cashflow): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([Cashflow::TYPE_INCOME, Cashflow::TYPE_EXPENSE])],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'logged_at' => ['required', 'date'],
        ]);

        $cashflow->update([
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => (int) $validated['amount'],
            'notes' => $validated['notes'] ?? null,
            'logged_at' => Carbon::parse($validated['logged_at'], 'Asia/Jakarta'),
        ]);

        return $this->redirectTab('cashflows', 'success', 'Data cashflow berhasil diperbarui.');
    }

    public function destroyCashflow(Cashflow $cashflow): RedirectResponse
    {
        $cashflow->delete();

        return $this->redirectTab('cashflows', 'success', 'Data cashflow berhasil dihapus.');
    }

    public function storeTrade(Request $request): RedirectResponse
    {
        $validated = $this->validateTrade($request);

        TradeLog::query()->create([
            'pair' => strtoupper(trim($validated['pair'] ?? 'XAUUSD')) ?: 'XAUUSD',
            'result' => $validated['result'],
            'pnl_amount' => $this->normalizeTradePnl($validated['result'], (float) $validated['pnl_amount']),
            'notes' => $validated['notes'] ?? null,
            'traded_at' => ! empty($validated['traded_at'])
                ? Carbon::parse($validated['traded_at'], 'Asia/Jakarta')
                : now('Asia/Jakarta'),
        ]);

        return $this->redirectTab('trades', 'success', 'Jurnal trading berhasil dicatat.');
    }

    public function updateTrade(Request $request, TradeLog $trade): RedirectResponse
    {
        $validated = $this->validateTrade($request, requireDate: true);

        $trade->update([
            'pair' => strtoupper(trim($validated['pair'] ?? 'XAUUSD')) ?: 'XAUUSD',
            'result' => $validated['result'],
            'pnl_amount' => $this->normalizeTradePnl($validated['result'], (float) $validated['pnl_amount']),
            'notes' => $validated['notes'] ?? null,
            'traded_at' => Carbon::parse((string) $validated['traded_at'], 'Asia/Jakarta'),
        ]);

        return $this->redirectTab('trades', 'success', 'Jurnal trading berhasil diperbarui.');
    }

    public function destroyTrade(TradeLog $trade): RedirectResponse
    {
        $trade->delete();

        return $this->redirectTab('trades', 'success', 'Jurnal trading berhasil dihapus.');
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'tags' => ['nullable', 'string', 'max:255'],
        ]);

        Note::query()->create($validated);

        return $this->redirectTab('notes', 'success', 'Catatan cepat berhasil disimpan.');
    }

    public function updateNote(Request $request, Note $note): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'tags' => ['nullable', 'string', 'max:255'],
        ]);

        $note->update($validated);

        return $this->redirectTab('notes', 'success', 'Catatan berhasil diperbarui.');
    }

    public function destroyNote(Note $note): RedirectResponse
    {
        $note->delete();

        return $this->redirectTab('notes', 'success', 'Catatan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateBetta(Request $request): array
    {
        $validated = $request->validate([
            'tank_name' => ['required', 'string', 'max:255'],
            'activity' => ['required', Rule::in(array_keys(BettaSchedule::ACTIVITIES))],
            'schedule_type' => ['required', Rule::in([BettaSchedule::TYPE_WEEKLY, BettaSchedule::TYPE_INTERVAL])],
            'schedule_value' => ['required', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['schedule_type'] === BettaSchedule::TYPE_WEEKLY) {
            $day = ClassSchedule::normalizeDay($validated['schedule_value']);
            if ($day === null) {
                throw ValidationException::withMessages([
                    'schedule_value' => 'Untuk tipe weekly, isi nama hari seperti sunday / senin.',
                ]);
            }
            $validated['schedule_value'] = $day;
        } else {
            $days = (int) $validated['schedule_value'];
            if ($days < 1) {
                throw ValidationException::withMessages([
                    'schedule_value' => 'Untuk tipe interval, isi angka hari minimal 1.',
                ]);
            }
            $validated['schedule_value'] = (string) $days;
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateTrade(Request $request, bool $requireDate = false): array
    {
        return $request->validate([
            'pair' => ['nullable', 'string', 'max:20'],
            'result' => ['required', Rule::in([TradeLog::RESULT_WIN, TradeLog::RESULT_LOSS, TradeLog::RESULT_BE])],
            'pnl_amount' => ['required', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'traded_at' => [$requireDate ? 'required' : 'nullable', 'date'],
        ]);
    }

    protected function normalizeTradePnl(string $result, float $amount): float
    {
        $normalized = match ($result) {
            TradeLog::RESULT_LOSS => -1 * abs($amount),
            TradeLog::RESULT_WIN => abs($amount),
            default => $amount,
        };

        return round($normalized, 2);
    }

    /**
     * @param  Collection<int, Cashflow>  $items
     * @return array{income: int, expense: int, net: int}
     */
    protected function summarizeCashflows(Collection $items): array
    {
        $income = (int) $items->where('type', Cashflow::TYPE_INCOME)->sum('amount');
        $expense = (int) $items->where('type', Cashflow::TYPE_EXPENSE)->sum('amount');

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
        ];
    }

    /**
     * @param  Collection<int, TradeLog>  $items
     * @return array{total: int, wins: int, losses: int, bes: int, pnl: float, win_rate: float}
     */
    protected function summarizeTrades(Collection $items): array
    {
        $total = $items->count();
        $wins = $items->where('result', TradeLog::RESULT_WIN)->count();
        $losses = $items->where('result', TradeLog::RESULT_LOSS)->count();
        $bes = $items->where('result', TradeLog::RESULT_BE)->count();
        $pnl = round((float) $items->sum('pnl_amount'), 2);
        $winRate = $total > 0 ? round(($wins / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'wins' => $wins,
            'losses' => $losses,
            'bes' => $bes,
            'pnl' => $pnl,
            'win_rate' => $winRate,
        ];
    }

    protected function resolveRedirectTab(Request $request, string $default): string
    {
        $tab = (string) $request->input('redirect_tab', $default);

        return in_array($tab, self::TABS, true) ? $tab : $default;
    }

    protected function redirectTab(string $tab, string $flashKey, string $message): RedirectResponse
    {
        return redirect()
            ->route('dashboard', ['tab' => $tab])
            ->with($flashKey, $message);
    }
}
