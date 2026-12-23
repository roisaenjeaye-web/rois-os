<?php

namespace App\Http\Controllers;

use App\Models\BettaSchedule;
use App\Models\BudgetSetting;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\CourseAttendance;
use App\Models\Goal;
use App\Models\KingdomEvent;
use App\Models\LifestyleLog;
use App\Models\Note;
use App\Models\Task;
use App\Models\TradeLog;
use App\Services\BudgetService;
use App\Services\CalendarService;
use App\Services\DeepSeekService;
use App\Services\IcsSyncService;
use App\Services\ReminderStageService;
use App\Services\StudentLifeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    /**
     * @var list<string>
     */
    protected const TABS = ['overview', 'input', 'tasks', 'schedules', 'attendance', 'betta', 'calendar', 'cashflows', 'trades', 'goals', 'lifestyle', 'kingdom', 'notes'];

    /**
     * @var list<string>
     */
    protected const INPUT_SECTIONS = ['cashflows', 'budget', 'tasks', 'trades', 'attendance', 'schedules', 'betta', 'goals', 'lifestyle', 'kingdom', 'notes'];

    public function index(
        Request $request,
        BudgetService $budgetService,
        StudentLifeService $studentLife,
        DeepSeekService $deepSeek,
        CalendarService $calendar,
        ReminderStageService $reminders,
    ): View {
        $now = now('Asia/Jakarta');
        $activeTab = (string) $request->query('tab', 'overview');
        if (! in_array($activeTab, self::TABS, true)) {
            $activeTab = 'overview';
        }

        $activeSection = (string) $request->query('section', 'cashflows');
        if (! in_array($activeSection, self::INPUT_SECTIONS, true)) {
            $activeSection = 'cashflows';
        }

        $weekStartStr = $now->copy()->startOfWeek()->format('Y-m-d H:i:s');
        $weekEndStr = $now->copy()->endOfWeek()->format('Y-m-d H:i:s');
        $monthStartStr = $now->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $monthEndStr = $now->copy()->endOfMonth()->format('Y-m-d H:i:s');

        $cfAgg = Cashflow::query()
            ->selectRaw(
                'COUNT(*) AS total_count, '
                .'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS all_income, '
                .'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS all_expense, '
                .'COALESCE(SUM(CASE WHEN type = ? AND logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS week_income, '
                .'COALESCE(SUM(CASE WHEN type = ? AND logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS week_expense, '
                .'COALESCE(SUM(CASE WHEN type = ? AND logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS month_income, '
                .'COALESCE(SUM(CASE WHEN type = ? AND logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS month_expense',
                [
                    Cashflow::TYPE_INCOME,
                    Cashflow::TYPE_EXPENSE,
                    Cashflow::TYPE_INCOME, $weekStartStr, $weekEndStr,
                    Cashflow::TYPE_EXPENSE, $weekStartStr, $weekEndStr,
                    Cashflow::TYPE_INCOME, $monthStartStr, $monthEndStr,
                    Cashflow::TYPE_EXPENSE, $monthStartStr, $monthEndStr,
                ]
            )
            ->first();

        $allInc = (int) ($cfAgg?->all_income ?? 0);
        $allExp = (int) ($cfAgg?->all_expense ?? 0);
        $wkInc = (int) ($cfAgg?->week_income ?? 0);
        $wkExp = (int) ($cfAgg?->week_expense ?? 0);
        $moInc = (int) ($cfAgg?->month_income ?? 0);
        $moExp = (int) ($cfAgg?->month_expense ?? 0);

        $cashflowSummary = [
            'total_count' => (int) ($cfAgg?->total_count ?? 0),
            'balance' => ['income' => $allInc, 'expense' => $allExp, 'net' => $allInc - $allExp],
            'week' => ['income' => $wkInc, 'expense' => $wkExp, 'net' => $wkInc - $wkExp],
            'month' => ['income' => $moInc, 'expense' => $moExp, 'net' => $moInc - $moExp],
        ];

        $trAgg = TradeLog::query()
            ->selectRaw(
                'COUNT(*) AS total_count, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS week_total, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS week_wins, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS week_losses, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS week_bes, '
                .'COALESCE(SUM(CASE WHEN traded_at BETWEEN ? AND ? THEN pnl_amount ELSE 0 END), 0) AS week_pnl, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS month_total, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS month_wins, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS month_losses, '
                .'SUM(CASE WHEN traded_at BETWEEN ? AND ? AND result = ? THEN 1 ELSE 0 END) AS month_bes, '
                .'COALESCE(SUM(CASE WHEN traded_at BETWEEN ? AND ? THEN pnl_amount ELSE 0 END), 0) AS month_pnl',
                [
                    $weekStartStr, $weekEndStr,
                    $weekStartStr, $weekEndStr, TradeLog::RESULT_WIN,
                    $weekStartStr, $weekEndStr, TradeLog::RESULT_LOSS,
                    $weekStartStr, $weekEndStr, TradeLog::RESULT_BE,
                    $weekStartStr, $weekEndStr,
                    $monthStartStr, $monthEndStr,
                    $monthStartStr, $monthEndStr, TradeLog::RESULT_WIN,
                    $monthStartStr, $monthEndStr, TradeLog::RESULT_LOSS,
                    $monthStartStr, $monthEndStr, TradeLog::RESULT_BE,
                    $monthStartStr, $monthEndStr,
                ]
            )
            ->first();

        $wTotal = (int) ($trAgg?->week_total ?? 0);
        $wWins = (int) ($trAgg?->week_wins ?? 0);
        $mTotal = (int) ($trAgg?->month_total ?? 0);
        $mWins = (int) ($trAgg?->month_wins ?? 0);

        $tradeSummary = [
            'total_count' => (int) ($trAgg?->total_count ?? 0),
            'week' => [
                'total' => $wTotal,
                'wins' => $wWins,
                'losses' => (int) ($trAgg?->week_losses ?? 0),
                'bes' => (int) ($trAgg?->week_bes ?? 0),
                'pnl' => round((float) ($trAgg?->week_pnl ?? 0), 2),
                'win_rate' => $wTotal > 0 ? round(($wWins / $wTotal) * 100, 1) : 0.0,
            ],
            'month' => [
                'total' => $mTotal,
                'wins' => $mWins,
                'losses' => (int) ($trAgg?->month_losses ?? 0),
                'bes' => (int) ($trAgg?->month_bes ?? 0),
                'pnl' => round((float) ($trAgg?->month_pnl ?? 0), 2),
                'win_rate' => $mTotal > 0 ? round(($mWins / $mTotal) * 100, 1) : 0.0,
            ],
        ];

        $needsFullTasks = in_array($activeTab, ['overview', 'tasks'], true);
        if ($needsFullTasks) {
            $tasks = Task::query()
                ->select(['id', 'title', 'source', 'deadline', 'status', 'link', 'reminded_stage'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderBy('deadline')
                ->get();
            $pendingTasksCount = $tasks->where('status', Task::STATUS_PENDING)->count();
            $urgentTasksCount = $tasks->where('status', Task::STATUS_PENDING)
                ->filter(fn (Task $t): bool => $t->deadline->lte($now->copy()->addDays(3)->endOfDay()))
                ->count();
        } else {
            $tasks = collect();
            $taskAgg = Task::query()
                ->pending()
                ->selectRaw(
                    'COUNT(*) AS pending_count, SUM(CASE WHEN deadline <= ? THEN 1 ELSE 0 END) AS urgent_count',
                    [$now->copy()->addDays(3)->endOfDay()->format('Y-m-d H:i:s')]
                )
                ->first();
            $pendingTasksCount = (int) ($taskAgg?->pending_count ?? 0);
            $urgentTasksCount = (int) ($taskAgg?->urgent_count ?? 0);
        }

        $todayDay = mb_strtolower($now->englishDayOfWeek);
        $needsFullSchedules = in_array($activeTab, ['overview', 'schedules', 'attendance', 'input'], true);

        if ($needsFullSchedules) {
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
                ->select(['id', 'day_of_week', 'course_name', 'start_time', 'end_time', 'room_or_link', 'is_active'])
                ->orderByRaw($dayOrderSql)
                ->orderBy('start_time')
                ->get();
            $activeSchedulesCount = $schedules->where('is_active', true)->count();
            $classesTodayCount = $schedules->where('is_active', true)->where('day_of_week', $todayDay)->count();
        } else {
            $schedules = collect();
            $schedAgg = ClassSchedule::query()
                ->active()
                ->selectRaw('COUNT(*) AS active_count, SUM(CASE WHEN day_of_week = ? THEN 1 ELSE 0 END) AS today_count', [$todayDay])
                ->first();
            $activeSchedulesCount = (int) ($schedAgg?->active_count ?? 0);
            $classesTodayCount = (int) ($schedAgg?->today_count ?? 0);
        }

        $bettaSchedules = BettaSchedule::query()
            ->select(['id', 'tank_name', 'activity', 'schedule_type', 'schedule_value', 'last_done_at', 'notes', 'is_active'])
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        $noteSearch = trim((string) $request->query('q', ''));
        if ($activeTab === 'notes') {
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
                ->limit(100)
                ->get();
            $notesCount = $noteSearch === '' ? $notes->count() : Note::query()->count();
        } else {
            $notes = collect();
            $notesCount = Note::query()->count();
        }

        $todayBetta = $bettaSchedules
            ->filter(fn (BettaSchedule $item): bool => $item->isDueOn($now))
            ->values();

        $todayStats = [
            'classes_today' => $classesTodayCount,
            'active_schedules' => $activeSchedulesCount,
            'betta_due_today' => $todayBetta->count(),
            'pending_tasks' => $pendingTasksCount,
            'urgent_tasks' => $urgentTasksCount,
            'today_label' => (ClassSchedule::DAY_LABELS[$todayDay] ?? $todayDay).', '.$now->format('d M Y'),
        ];

        $needsAttendance = in_array($activeTab, ['overview', 'attendance'], true);
        if ($needsAttendance) {
            $attendanceRecords = CourseAttendance::query()
                ->orderByDesc('attended_at')
                ->orderByDesc('id')
                ->get(['id', 'class_schedule_id', 'course_name', 'meeting_number', 'status', 'notes', 'attended_at']);
            $attendanceSummaries = $studentLife->getCourseAttendanceSummary($now, $schedules, $attendanceRecords);
            $attendances = $activeTab === 'attendance' ? $attendanceRecords->take(50)->values() : collect();
            $attendanceCourseCount = count($attendanceSummaries);
        } else {
            $attendanceSummaries = [];
            $attendances = collect();
            $attendanceCourseCount = $activeSchedulesCount;
        }

        $lifestyleSummary = $studentLife->getLifestyleSummary($now);
        $lifestyleLogs = $activeTab === 'lifestyle'
            ? LifestyleLog::query()->orderByDesc('logged_at')->orderByDesc('id')->limit(50)->get()
            : collect();

        $kingdomSummary = $studentLife->getKingdomSummary($now);
        if ($activeTab === 'kingdom') {
            $kingdomEvents = KingdomEvent::query()->orderByDesc('occurred_at')->orderByDesc('id')->limit(50)->get();
        } elseif ($activeTab === 'overview') {
            $kingdomEvents = KingdomEvent::query()
                ->whereIn('status', [KingdomEvent::STATUS_OPEN, KingdomEvent::STATUS_IN_PROGRESS])
                ->orderByDesc('occurred_at')
                ->limit(4)
                ->get();
        } else {
            $kingdomEvents = collect();
        }

        $goalsSummary = $studentLife->getGoalsSummary();
        if (in_array($activeTab, ['goals', 'input'], true)) {
            $goals = Goal::query()->orderBy('status')->orderBy('category')->orderBy('id')->get();
        } elseif ($activeTab === 'overview') {
            $goals = Goal::query()->active()->orderBy('category')->orderBy('id')->limit(4)->get();
        } else {
            $goals = collect();
        }

        $todayClasses = $schedules
            ->where('is_active', true)
            ->where('day_of_week', $todayDay)
            ->values();

        if ($activeTab === 'cashflows') {
            $cashflows = Cashflow::query()->orderByDesc('logged_at')->orderByDesc('id')->limit(150)->get();
            $analyticsWindowStart = $now->copy()->subMonthsNoOverflow(5)->startOfMonth();
            $analyticsRows = Cashflow::query()
                ->where('logged_at', '>=', $analyticsWindowStart)
                ->orderByDesc('logged_at')
                ->get(['type', 'category', 'amount', 'notes', 'logged_at']);
            $cashflowAnalytics = $budgetService->getCashflowAnalytics($analyticsRows, $now);
        } elseif ($activeTab === 'overview') {
            $cashflows = Cashflow::query()->orderByDesc('logged_at')->orderByDesc('id')->limit(5)->get();
            $sparkRows = Cashflow::query()
                ->where('logged_at', '>=', $now->copy()->subDays(6)->startOfDay())
                ->get(['type', 'category', 'amount', 'notes', 'logged_at']);
            $cashflowAnalytics = $budgetService->getCashflowAnalytics($sparkRows, $now);
        } else {
            $cashflows = collect();
            $cashflowAnalytics = null;
        }

        $trades = $activeTab === 'trades'
            ? TradeLog::query()->orderByDesc('traded_at')->orderByDesc('id')->limit(100)->get()
            : collect();

        $budgetUsage = $budgetService->getUsageSummary($now);
        $nextPendingTask = $tasks
            ->where('status', Task::STATUS_PENDING)
            ->first(fn (Task $t): bool => $t->deadline->gt($now));

        return view('dashboard.index', [
            'activeTab' => $activeTab,
            'activeSection' => $activeSection,
            'now' => $now,
            'todayStats' => $todayStats,
            'todayClasses' => $todayClasses,
            'todayBetta' => $todayBetta,
            'cashflowSummary' => $cashflowSummary,
            'tradeSummary' => $tradeSummary,
            'tasks' => $tasks,
            'schedules' => $schedules,
            'bettaSchedules' => $bettaSchedules,
            'cashflows' => $cashflows,
            'trades' => $trades,
            'notes' => $notes,
            'notesCount' => $notesCount,
            'noteSearch' => $noteSearch,
            'attendanceSummaries' => $attendanceSummaries,
            'attendanceCourseCount' => $attendanceCourseCount,
            'attendances' => $attendances,
            'lifestyleSummary' => $lifestyleSummary,
            'lifestyleLogs' => $lifestyleLogs,
            'kingdomSummary' => $kingdomSummary,
            'kingdomEvents' => $kingdomEvents,
            'goalsSummary' => $goalsSummary,
            'goals' => $goals,
            'aiConfigured' => $activeTab === 'goals' ? $deepSeek->isConfigured() : false,
            'kingdomUrl' => trim((string) config('services.kingdom_jockey.url')),
            'kingdomAdminUrl' => trim((string) config('services.kingdom_jockey.admin_url')),
            'icsConfigured' => trim((string) config('services.rois.campus_ics_url')) !== '',
            'budgetUsage' => $budgetUsage,
            'cashflowAnalytics' => $cashflowAnalytics,
            'calendarIcsUrl' => $activeTab === 'calendar' && trim((string) config('services.rois.cron_secret')) !== ''
                ? route('api.calendar.ics', ['token' => (string) config('services.rois.cron_secret')])
                : null,
            'calendarShareInitial' => $activeTab === 'calendar'
                ? $calendar->buildShareSummary($now->copy(), $now->copy()->addDays(6), ['schedule', 'task'], 'agenda')
                : null,
            'taskCountdowns' => $activeTab === 'tasks'
                ? $tasks->mapWithKeys(fn (Task $t): array => [$t->id => $reminders->describeCountdown($t, $now)])->all()
                : [],
            'nextReminderCheckpoint' => $pendingTasksCount > 0 ? $reminders->getNextUpcomingCheckpoint($now) : null,
            'engagement' => $activeTab === 'overview'
                ? $studentLife->getEngagementSummary(
                    $now,
                    $todayClasses->count(),
                    $todayBetta->count(),
                    $budgetUsage['daily']['level'] !== 'exceeded'
                )
                : null,
            'nextPendingTask' => $nextPendingTask,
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

    public function calendarShare(Request $request, CalendarService $calendar): JsonResponse
    {
        $now = now('Asia/Jakarta');

        try {
            $start = $request->filled('start_date')
                ? Carbon::parse((string) $request->query('start_date'), 'Asia/Jakarta')
                : $now->copy();
        } catch (Throwable) {
            $start = $now->copy();
        }

        try {
            $end = $request->filled('end_date')
                ? Carbon::parse((string) $request->query('end_date'), 'Asia/Jakarta')
                : $start->copy()->addDays(6);
        } catch (Throwable) {
            $end = $start->copy()->addDays(6);
        }

        $rawModules = $request->query('modules', 'schedule,task');
        $modules = is_array($rawModules)
            ? array_map(strval(...), $rawModules)
            : array_filter(array_map('trim', explode(',', (string) $rawModules)));

        $mode = (string) $request->query('mode', 'agenda');

        return response()->json([
            'ok' => true,
            ...$calendar->buildShareSummary($start, $end, $modules, $mode),
        ]);
    }

    public function tickReminders(ReminderStageService $reminders): JsonResponse
    {
        $now = now('Asia/Jakarta');
        $result = $reminders->processDueReminders($now);

        return response()->json([
            'ok' => true,
            ...$result,
            'next_checkpoint' => $reminders->getNextUpcomingCheckpoint($now),
        ]);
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
            'source' => ['required', Rule::in(array_keys(Task::SOURCES))],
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

        return $this->redirectFromRequest($request, 'tasks', 'success', 'Tugas / janji baru berhasil ditambahkan.');
    }

    public function updateTask(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source' => ['required', Rule::in(array_keys(Task::SOURCES))],
            'deadline' => ['required', 'date'],
            'status' => ['required', Rule::in([Task::STATUS_PENDING, Task::STATUS_DONE])],
            'link' => ['nullable', 'url', 'max:1000'],
        ]);

        $newDeadline = Carbon::parse($validated['deadline'], 'Asia/Jakarta');
        $deadlineChanged = $task->deadline->ne($newDeadline);
        $remindedLevel = $task->reminded_level;
        $remindedStage = $task->reminded_stage;

        if ($deadlineChanged) {
            $remindedStage = null;
            if ($newDeadline->gt(now('Asia/Jakarta')->addHours(3))) {
                $remindedLevel = 0;
            }
        }

        $task->update([
            'title' => $validated['title'],
            'source' => $validated['source'],
            'deadline' => $newDeadline,
            'status' => $validated['status'],
            'link' => $validated['link'] ?? null,
            'reminded_level' => $remindedLevel,
            'reminded_stage' => $remindedStage,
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

        return $this->redirectFromRequest($request, 'schedules', 'success', 'Jadwal kuliah berhasil ditambahkan.');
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

        return $this->redirectFromRequest($request, 'betta', 'success', 'Jadwal perawatan cupang berhasil ditambahkan.');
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

        return $this->redirectFromRequest($request, 'cashflows', 'success', 'Konfigurasi batas budget berhasil diperbarui.', 'budget');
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

        return $this->redirectFromRequest($request, 'cashflows', 'success', 'Transaksi cashflow berhasil dicatat.');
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

        return $this->redirectFromRequest($request, 'trades', 'success', 'Jurnal trading berhasil dicatat.');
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

        return $this->redirectFromRequest($request, 'notes', 'success', 'Catatan cepat berhasil disimpan.');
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

    public function storeAttendance(Request $request, StudentLifeService $studentLife): RedirectResponse
    {
        $validated = $request->validate([
            'class_schedule_id' => ['nullable', 'integer', 'exists:class_schedules,id'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(CourseAttendance::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attended_at' => ['nullable', 'date'],
        ]);

        $schedule = ! empty($validated['class_schedule_id'])
            ? ClassSchedule::query()->find((int) $validated['class_schedule_id'])
            : null;
        $courseName = trim((string) ($schedule?->course_name ?: ($validated['course_name'] ?? '')));

        if ($courseName === '') {
            throw ValidationException::withMessages([
                'course_name' => 'Pilih jadwal kuliah atau isi nama mata kuliah.',
            ]);
        }

        $at = ! empty($validated['attended_at'])
            ? Carbon::parse((string) $validated['attended_at'], 'Asia/Jakarta')
            : now('Asia/Jakarta');

        $attendance = $studentLife->recordAttendance($schedule, $courseName, $validated['status'], $validated['notes'] ?? null, $at);

        return $this->redirectFromRequest(
            $request,
            'attendance',
            'success',
            "Presensi {$attendance->course_name} (Pertemuan #{$attendance->meeting_number}) dicatat: {$attendance->status}."
        );
    }

    public function destroyAttendance(CourseAttendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return $this->redirectTab('attendance', 'success', 'Riwayat presensi berhasil dihapus.');
    }

    public function storeLifestyle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in([LifestyleLog::CATEGORY_WORKOUT, LifestyleLog::CATEGORY_GAMING])],
            'activity' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'logged_at' => ['nullable', 'date'],
        ]);

        LifestyleLog::query()->create([
            'category' => $validated['category'],
            'activity' => $validated['activity'],
            'duration_minutes' => (int) $validated['duration_minutes'],
            'notes' => $validated['notes'] ?? null,
            'logged_at' => ! empty($validated['logged_at'])
                ? Carbon::parse((string) $validated['logged_at'], 'Asia/Jakarta')
                : now('Asia/Jakarta'),
        ]);

        return $this->redirectFromRequest($request, 'lifestyle', 'success', 'Aktivitas berhasil dicatat.');
    }

    public function destroyLifestyle(LifestyleLog $lifestyle): RedirectResponse
    {
        $lifestyle->delete();

        return $this->redirectTab('lifestyle', 'success', 'Catatan aktivitas dihapus.');
    }

    public function storeKingdom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in([KingdomEvent::STATUS_OPEN, KingdomEvent::STATUS_IN_PROGRESS, KingdomEvent::STATUS_DONE])],
            'payload_url' => ['nullable', 'url', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        KingdomEvent::query()->create([
            'event_type' => 'manual',
            'title' => $validated['title'],
            'amount' => (int) ($validated['amount'] ?? 0),
            'status' => $validated['status'],
            'payload_url' => $validated['payload_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'occurred_at' => now('Asia/Jakarta'),
        ]);

        return $this->redirectFromRequest($request, 'kingdom', 'success', 'Order / catatan Kingdom Jockey ditambahkan.');
    }

    public function toggleKingdom(Request $request, KingdomEvent $kingdom): RedirectResponse
    {
        $nextStatus = match ($kingdom->status) {
            KingdomEvent::STATUS_OPEN => KingdomEvent::STATUS_IN_PROGRESS,
            KingdomEvent::STATUS_IN_PROGRESS => KingdomEvent::STATUS_DONE,
            default => KingdomEvent::STATUS_OPEN,
        };

        $kingdom->update(['status' => $nextStatus]);

        return $this->redirectTab(
            $this->resolveRedirectTab($request, 'kingdom'),
            'success',
            "Status order #{$kingdom->id} diubah ke {$nextStatus}."
        );
    }

    public function destroyKingdom(KingdomEvent $kingdom): RedirectResponse
    {
        $kingdom->delete();

        return $this->redirectTab('kingdom', 'success', 'Data Kingdom Jockey dihapus.');
    }

    public function storeGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in([Goal::CATEGORY_FINANCE, Goal::CATEGORY_KNOWLEDGE])],
            'title' => ['required', 'string', 'max:255'],
            'target_value' => ['required', 'integer', 'min:1'],
            'current_value' => ['nullable', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:24'],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $current = (int) ($validated['current_value'] ?? 0);
        $target = (int) $validated['target_value'];

        Goal::query()->create([
            'category' => $validated['category'],
            'title' => $validated['title'],
            'target_value' => $target,
            'current_value' => $current,
            'unit' => $validated['unit'],
            'target_date' => $validated['target_date'] ?? null,
            'status' => $current >= $target ? Goal::STATUS_COMPLETED : Goal::STATUS_ACTIVE,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->redirectFromRequest($request, 'goals', 'success', 'Goal baru berhasil ditambahkan.');
    }

    public function updateGoal(Request $request, Goal $goal): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in([Goal::CATEGORY_FINANCE, Goal::CATEGORY_KNOWLEDGE])],
            'title' => ['required', 'string', 'max:255'],
            'target_value' => ['required', 'integer', 'min:1'],
            'current_value' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:24'],
            'target_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in([Goal::STATUS_ACTIVE, Goal::STATUS_COMPLETED])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $goal->update($validated);

        return $this->redirectTab('goals', 'success', "Goal \"{$goal->title}\" berhasil diperbarui.");
    }

    public function addGoalProgress(Request $request, Goal $goal): RedirectResponse
    {
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'min:1'],
        ]);

        $goal->addProgress((int) $validated['delta']);

        return $this->redirectFromRequest($request, 'goals', 'success', "Progres goal \"{$goal->title}\" diperbarui ({$goal->progressPercentage()}%).");
    }

    public function destroyGoal(Goal $goal): RedirectResponse
    {
        $goal->delete();

        return $this->redirectTab('goals', 'success', 'Goal berhasil dihapus.');
    }

    public function askAiCoach(Request $request, DeepSeekService $deepSeek, StudentLifeService $studentLife, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        try {
            $context = $studentLife->buildAiContextSnapshot($budgetService);
            $reply = $deepSeek->askCoach($validated['question'], $context);

            return redirect()
                ->route('dashboard', ['tab' => 'goals'])
                ->with('ai_question', $validated['question'])
                ->with('ai_reply', $reply);
        } catch (Throwable $exception) {
            return $this->redirectTab('goals', 'error', 'DeepSeek AI Coach gagal: '.$exception->getMessage());
        }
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

    protected function redirectFromRequest(Request $request, string $defaultTab, string $flashKey, string $message, ?string $defaultSection = null): RedirectResponse
    {
        $tab = $this->resolveRedirectTab($request, $defaultTab);
        $params = ['tab' => $tab];

        if ($tab === 'input') {
            $section = (string) $request->input('redirect_section', $defaultSection ?? $defaultTab);
            $params['section'] = in_array($section, self::INPUT_SECTIONS, true) ? $section : 'cashflows';

            return redirect()
                ->route('dashboard', $params)
                ->with($flashKey, $message)
                ->with('view_tab', $defaultTab);
        }

        return redirect()
            ->route('dashboard', $params)
            ->with($flashKey, $message);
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
