<?php

namespace App\Services;

use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\CourseAttendance;
use App\Models\Goal;
use App\Models\KingdomEvent;
use App\Models\LifestyleLog;
use App\Models\Task;
use App\Models\TradeLog;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Throwable;
use Illuminate\Support\Collection;

class StudentLifeService
{
    public function recordAttendance(
        ?ClassSchedule $schedule,
        string $courseName,
        string $status = CourseAttendance::STATUS_HADIR,
        ?string $notes = null,
        ?CarbonInterface $at = null,
    ): CourseAttendance {
        $timestamp = ($at ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $canonicalName = trim($schedule?->course_name ?: $courseName);

        $lastMeeting = (int) CourseAttendance::query()
            ->where(function ($query) use ($schedule, $canonicalName): void {
                if ($schedule !== null) {
                    $query->where('class_schedule_id', $schedule->id)
                        ->orWhere('course_name', $canonicalName);
                } else {
                    $query->where('course_name', $canonicalName);
                }
            })
            ->max('meeting_number');

        return CourseAttendance::query()->create([
            'class_schedule_id' => $schedule?->id,
            'course_name' => $canonicalName,
            'meeting_number' => $lastMeeting + 1,
            'status' => $status,
            'notes' => $notes,
            'attended_at' => $timestamp,
        ]);
    }

    /**
     * @return array{
     *     course_name: string,
     *     schedule_id: ?int,
     *     hadir: int,
     *     izin: int,
     *     sakit: int,
     *     alpa: int,
     *     total_recorded: int,
     *     target_meetings: int,
     *     remaining_meetings: int,
     *     attendance_pct: float,
     *     attended_today: bool,
     *     is_warning: bool
     * }
     */
    public function getCourseStats(string $courseName, ?int $scheduleId = null, ?CarbonInterface $now = null): array
    {
        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');

        $records = CourseAttendance::query()
            ->where(function ($query) use ($courseName, $scheduleId): void {
                $query->where('course_name', $courseName);
                if ($scheduleId !== null) {
                    $query->orWhere('class_schedule_id', $scheduleId);
                }
            })
            ->get();

        return $this->summarizeAttendanceRecords($courseName, $scheduleId, $records, $today);
    }

    /**
     * @return list<array{
     *     course_name: string,
     *     schedule_id: ?int,
     *     hadir: int,
     *     izin: int,
     *     sakit: int,
     *     alpa: int,
     *     total_recorded: int,
     *     target_meetings: int,
     *     remaining_meetings: int,
     *     attendance_pct: float,
     *     attended_today: bool,
     *     is_warning: bool
     * }>
     */
    public function getCourseAttendanceSummary(
        ?CarbonInterface $now = null,
        ?Collection $preloadedSchedules = null,
        ?Collection $preloadedRecords = null,
    ): array {
        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $schedules = $preloadedSchedules !== null
            ? $preloadedSchedules->where('is_active', true)->sortBy('course_name')->values()
            : ClassSchedule::query()->active()->orderBy('course_name')->get(['id', 'course_name', 'is_active']);

        $allRecords = $preloadedRecords ?? CourseAttendance::query()
            ->orderByDesc('attended_at')
            ->get(['id', 'class_schedule_id', 'course_name', 'status', 'attended_at']);

        $coursesByName = [];
        foreach ($schedules as $schedule) {
            if (! isset($coursesByName[$schedule->course_name])) {
                $coursesByName[$schedule->course_name] = $schedule->id;
            }
        }
        foreach ($allRecords as $record) {
            if (! isset($coursesByName[$record->course_name])) {
                $coursesByName[$record->course_name] = $record->class_schedule_id;
            }
        }

        $summaries = [];
        foreach ($coursesByName as $courseName => $scheduleId) {
            $records = $allRecords->filter(
                fn (CourseAttendance $item): bool => $item->course_name === $courseName
                    || ($scheduleId !== null && $item->class_schedule_id === $scheduleId)
            );
            $summaries[] = $this->summarizeAttendanceRecords($courseName, $scheduleId, $records, $today);
        }

        return $summaries;
    }

    public function findScheduleForAttendance(string $courseQuery = '', ?CarbonInterface $now = null): ?ClassSchedule
    {
        $trimmed = trim($courseQuery);
        if ($trimmed !== '') {
            return ClassSchedule::query()
                ->active()
                ->where('course_name', 'like', '%'.$trimmed.'%')
                ->orderBy('id')
                ->first();
        }

        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $todayDay = mb_strtolower($today->englishDayOfWeek);

        $todayClasses = ClassSchedule::query()
            ->active()
            ->forDay($todayDay)
            ->orderBy('start_time')
            ->get();

        if ($todayClasses->isEmpty()) {
            return null;
        }

        $currentTime = $today->format('H:i:s');

        $ongoing = $todayClasses->first(
            fn (ClassSchedule $class): bool => (string) $class->start_time <= $currentTime
                && (string) $class->end_time >= $currentTime
        );
        if ($ongoing !== null) {
            return $ongoing;
        }

        $upcoming = $todayClasses->first(
            fn (ClassSchedule $class): bool => (string) $class->start_time >= $currentTime
        );

        return $upcoming ?? $todayClasses->first();
    }

    /**
     * @return Collection<int, ClassSchedule>
     */
    public function findClassesStartingSoon(int $minutesWindow = 20, ?CarbonInterface $now = null): Collection
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $todayDay = mb_strtolower($target->englishDayOfWeek);
        $todayDate = $target->format('Y-m-d');

        $todayClasses = ClassSchedule::query()
            ->active()
            ->forDay($todayDay)
            ->orderBy('start_time')
            ->get();

        $attendedToday = CourseAttendance::query()
            ->whereBetween('attended_at', [$target->copy()->startOfDay(), $target->copy()->endOfDay()])
            ->get();

        return $todayClasses->filter(function (ClassSchedule $class) use ($target, $todayDate, $minutesWindow, $attendedToday): bool {
            $classStart = Carbon::parse("{$todayDate} {$class->start_time}", 'Asia/Jakarta');
            $diffMinutes = $target->diffInMinutes($classStart, false);

            if ($diffMinutes < -5 || $diffMinutes > $minutesWindow) {
                return false;
            }

            $alreadyMarked = $attendedToday->contains(
                fn (CourseAttendance $att): bool => $att->class_schedule_id === $class->id
                    || $att->course_name === $class->course_name
            );

            return ! $alreadyMarked;
        })->values();
    }

    /**
     * @return array{
     *     today: array{workout_sessions: int, workout_minutes: int, gaming_sessions: int, gaming_minutes: int},
     *     week: array{workout_sessions: int, workout_minutes: int, gaming_sessions: int, gaming_minutes: int}
     * }
     */
    public function getLifestyleSummary(?CarbonInterface $now = null): array
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $todayStart = $target->copy()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = $target->copy()->endOfDay()->format('Y-m-d H:i:s');
        $weekStart = $target->copy()->startOfWeek()->format('Y-m-d H:i:s');
        $weekEnd = $target->copy()->endOfWeek()->format('Y-m-d H:i:s');

        $woCat = LifestyleLog::CATEGORY_WORKOUT;
        $gmCat = LifestyleLog::CATEGORY_GAMING;

        $row = LifestyleLog::query()
            ->whereBetween('logged_at', [$weekStart, $weekEnd])
            ->selectRaw(
                'SUM(CASE WHEN category = ? AND logged_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS today_wo_sessions, '
                .'COALESCE(SUM(CASE WHEN category = ? AND logged_at BETWEEN ? AND ? THEN duration_minutes ELSE 0 END), 0) AS today_wo_minutes, '
                .'SUM(CASE WHEN category = ? AND logged_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS today_gm_sessions, '
                .'COALESCE(SUM(CASE WHEN category = ? AND logged_at BETWEEN ? AND ? THEN duration_minutes ELSE 0 END), 0) AS today_gm_minutes, '
                .'SUM(CASE WHEN category = ? THEN 1 ELSE 0 END) AS week_wo_sessions, '
                .'COALESCE(SUM(CASE WHEN category = ? THEN duration_minutes ELSE 0 END), 0) AS week_wo_minutes, '
                .'SUM(CASE WHEN category = ? THEN 1 ELSE 0 END) AS week_gm_sessions, '
                .'COALESCE(SUM(CASE WHEN category = ? THEN duration_minutes ELSE 0 END), 0) AS week_gm_minutes',
                [
                    $woCat, $todayStart, $todayEnd,
                    $woCat, $todayStart, $todayEnd,
                    $gmCat, $todayStart, $todayEnd,
                    $gmCat, $todayStart, $todayEnd,
                    $woCat, $woCat, $gmCat, $gmCat,
                ]
            )
            ->first();

        return [
            'today' => [
                'workout_sessions' => (int) ($row?->today_wo_sessions ?? 0),
                'workout_minutes' => (int) ($row?->today_wo_minutes ?? 0),
                'gaming_sessions' => (int) ($row?->today_gm_sessions ?? 0),
                'gaming_minutes' => (int) ($row?->today_gm_minutes ?? 0),
            ],
            'week' => [
                'workout_sessions' => (int) ($row?->week_wo_sessions ?? 0),
                'workout_minutes' => (int) ($row?->week_wo_minutes ?? 0),
                'gaming_sessions' => (int) ($row?->week_gm_sessions ?? 0),
                'gaming_minutes' => (int) ($row?->week_gm_minutes ?? 0),
            ],
        ];
    }

    /**
     * @return array{open_count: int, today_count: int, week_amount: int, month_amount: int}
     */
    public function getKingdomSummary(?CarbonInterface $now = null): array
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $todayStart = $target->copy()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = $target->copy()->endOfDay()->format('Y-m-d H:i:s');
        $weekStart = $target->copy()->startOfWeek()->format('Y-m-d H:i:s');
        $weekEnd = $target->copy()->endOfWeek()->format('Y-m-d H:i:s');
        $monthStart = $target->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $monthEnd = $target->copy()->endOfMonth()->format('Y-m-d H:i:s');

        $row = KingdomEvent::query()
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) AS open_count, '
                .'SUM(CASE WHEN occurred_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS today_count, '
                .'COALESCE(SUM(CASE WHEN occurred_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS week_amount, '
                .'COALESCE(SUM(CASE WHEN occurred_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS month_amount',
                [
                    KingdomEvent::STATUS_OPEN,
                    KingdomEvent::STATUS_IN_PROGRESS,
                    $todayStart,
                    $todayEnd,
                    $weekStart,
                    $weekEnd,
                    $monthStart,
                    $monthEnd,
                ]
            )
            ->first();

        return [
            'open_count' => (int) ($row?->open_count ?? 0),
            'today_count' => (int) ($row?->today_count ?? 0),
            'week_amount' => (int) ($row?->week_amount ?? 0),
            'month_amount' => (int) ($row?->month_amount ?? 0),
        ];
    }

    /**
     * @return array{
     *     active_count: int,
     *     completed_count: int,
     *     finance_target: int,
     *     finance_current: int,
     *     knowledge_active: int,
     *     knowledge_completed: int
     * }
     */
    public function getGoalsSummary(): array
    {
        $row = Goal::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS active_count, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed_count, '
                .'COALESCE(SUM(CASE WHEN category = ? THEN target_value ELSE 0 END), 0) AS finance_target, '
                .'COALESCE(SUM(CASE WHEN category = ? THEN current_value ELSE 0 END), 0) AS finance_current, '
                .'SUM(CASE WHEN category = ? AND status = ? THEN 1 ELSE 0 END) AS knowledge_active, '
                .'SUM(CASE WHEN category = ? AND status = ? THEN 1 ELSE 0 END) AS knowledge_completed',
                [
                    Goal::STATUS_ACTIVE,
                    Goal::STATUS_COMPLETED,
                    Goal::CATEGORY_FINANCE,
                    Goal::CATEGORY_FINANCE,
                    Goal::CATEGORY_KNOWLEDGE,
                    Goal::STATUS_ACTIVE,
                    Goal::CATEGORY_KNOWLEDGE,
                    Goal::STATUS_COMPLETED,
                ]
            )
            ->first();

        return [
            'active_count' => (int) ($row?->active_count ?? 0),
            'completed_count' => (int) ($row?->completed_count ?? 0),
            'finance_target' => (int) ($row?->finance_target ?? 0),
            'finance_current' => (int) ($row?->finance_current ?? 0),
            'knowledge_active' => (int) ($row?->knowledge_active ?? 0),
            'knowledge_completed' => (int) ($row?->knowledge_completed ?? 0),
        ];
    }

    public function applyGoalProgress(
        string $category,
        string $title,
        int $delta,
        int $defaultTarget,
        string $unit,
        ?string $notes = null,
    ): Goal {
        $goal = Goal::query()
            ->where('category', $category)
            ->where('status', Goal::STATUS_ACTIVE)
            ->where('title', 'like', '%'.$title.'%')
            ->first();

        if ($goal === null) {
            $goal = Goal::query()->create([
                'category' => $category,
                'title' => mb_substr($title, 0, 255),
                'target_value' => max($delta, $defaultTarget),
                'current_value' => 0,
                'unit' => $unit,
                'status' => Goal::STATUS_ACTIVE,
                'notes' => $notes,
            ]);
        } elseif ($notes !== null && $notes !== '') {
            $goal->notes = $notes;
        }

        return $goal->addProgress($delta);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAiContextSnapshot(BudgetService $budget, ?CarbonInterface $now = null): array
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $usage = $budget->getUsageSummary($target);
        $lifestyle = $this->getLifestyleSummary($target);
        $kingdom = $this->getKingdomSummary($target);
        $goals = Goal::query()->orderBy('status')->orderBy('id')->limit(10)->get();

        $tradesWeek = TradeLog::query()
            ->whereBetween('traded_at', [$target->copy()->startOfWeek(), $target->copy()->endOfWeek()])
            ->get();

        return [
            'wib_now' => $target->format('Y-m-d H:i'),
            'budget' => [
                'daily_spent' => $usage['daily']['spent'],
                'daily_limit' => $usage['daily']['limit'],
                'daily_remaining' => $usage['daily']['remaining'],
                'monthly_spent' => $usage['monthly']['spent'],
                'monthly_limit' => $usage['monthly']['limit'],
            ],
            'tasks_pending' => Task::query()
                ->pending()
                ->orderBy('deadline')
                ->limit(5)
                ->get(['id', 'title', 'source', 'deadline'])
                ->map(fn (Task $t): array => [
                    'title' => $t->title,
                    'source' => $t->source,
                    'deadline' => $t->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                ])
                ->all(),
            'goals' => $goals->map(fn (Goal $g): array => [
                'category' => $g->category,
                'title' => $g->title,
                'current' => $g->current_value,
                'target' => $g->target_value,
                'unit' => $g->unit,
                'progress_pct' => $g->progressPercentage(),
                'status' => $g->status,
            ])->all(),
            'attendance_warnings' => array_values(array_filter(
                $this->getCourseAttendanceSummary($target),
                fn (array $c): bool => $c['is_warning']
            )),
            'lifestyle_week' => $lifestyle['week'],
            'rok_db_live' => $this->fetchRokDbLiveSnapshot(),
            'kingdom_jockey' => $kingdom,
            'trading_week' => [
                'total' => $tradesWeek->count(),
                'pnl' => round((float) $tradesWeek->sum('pnl_amount'), 2),
            ],
        ];
    }

    /**
     * @param  Collection<int, CourseAttendance>  $records
     * @return array{
     *     course_name: string,
     *     schedule_id: ?int,
     *     hadir: int,
     *     izin: int,
     *     sakit: int,
     *     alpa: int,
     *     total_recorded: int,
     *     target_meetings: int,
     *     remaining_meetings: int,
     *     attendance_pct: float,
     *     attended_today: bool,
     *     is_warning: bool
     * }
     */
    protected function summarizeAttendanceRecords(
        string $courseName,
        ?int $scheduleId,
        Collection $records,
        CarbonInterface $today,
    ): array {
        $hadir = $records->where('status', CourseAttendance::STATUS_HADIR)->count();
        $izin = $records->where('status', CourseAttendance::STATUS_IZIN)->count();
        $sakit = $records->where('status', CourseAttendance::STATUS_SAKIT)->count();
        $alpa = $records->where('status', CourseAttendance::STATUS_ALPA)->count();
        $totalRecorded = $records->count();
        $target = CourseAttendance::TARGET_MEETINGS;
        $attendancePct = $totalRecorded > 0 ? round(($hadir / $totalRecorded) * 100, 1) : 100.0;
        $attendedToday = $records->contains(
            fn (CourseAttendance $item): bool => $item->attended_at->isSameDay($today)
        );

        return [
            'course_name' => $courseName,
            'schedule_id' => $scheduleId,
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpa' => $alpa,
            'total_recorded' => $totalRecorded,
            'target_meetings' => $target,
            'remaining_meetings' => max(0, $target - $totalRecorded),
            'attendance_pct' => $attendancePct,
            'attended_today' => $attendedToday,
            'is_warning' => $totalRecorded >= 3 && $attendancePct < 75.0,
        ];
    }

    /**
     * Build calm daily momentum, 14-day consistency heatmap, and focus cues for the Overview hero.
     *
     * @return array{
     *     greeting: string,
     *     quote: string,
     *     daily_score: int,
     *     daily_hint: string,
     *     streak_days: int,
     *     active_today_count: int,
     *     heatmap_14d: list<array{date: string, count: int, level: int}>
     * }
     */
    public function getEngagementSummary(
        ?CarbonInterface $now = null,
        int $classesTodayCount = 0,
        int $bettaDueRemaining = 0,
        bool $budgetWithinLimit = true,
    ): array {
        $current = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $hour = $current->hour;

        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi, Rois',
            $hour >= 11 && $hour < 15 => 'Selamat Siang, Rois',
            $hour >= 15 && $hour < 19 => 'Selamat Sore, Rois',
            default => 'Selamat Malam, Rois',
        };

        $quotes = [
            'Fokus satu hal paling berdampak sebelum mengejar banyak hal sekaligus.',
            'Disiplin kecil setiap hari selalu mengalahkan niat besar yang cuma sesekali.',
            'Jaga saldo tetap tenang, jaga jadwal tetap rapi, hasil akan mengikuti proses.',
            'Tugas selesai lebih awal memberi ruang kepala untuk ide & eksekusi bisnis.',
            'Trading terbaik adalah yang sesuai rencana, bukan yang paling sering entry.',
            'Konsistensi 1% setiap hari jauh lebih kuat daripada sprint semalam.',
            'Istirahat cukup dan waktu main yang terukur membuat fokus besok tetap tajam.',
        ];
        $quote = $quotes[$current->dayOfYear % count($quotes)];

        $since = $current->copy()->subDays(13)->startOfDay()->format('Y-m-d H:i:s');
        $countsByDate = [];

        $queries = [
            Task::query()->done()->where('updated_at', '>=', $since)->selectRaw('DATE(updated_at) as d, COUNT(*) as c')->groupBy('d')->get(),
            Cashflow::query()->where('logged_at', '>=', $since)->selectRaw('DATE(logged_at) as d, COUNT(*) as c')->groupBy('d')->get(),
            CourseAttendance::query()->where('attended_at', '>=', $since)->selectRaw('DATE(attended_at) as d, COUNT(*) as c')->groupBy('d')->get(),
            LifestyleLog::query()->where('logged_at', '>=', $since)->selectRaw('DATE(logged_at) as d, COUNT(*) as c')->groupBy('d')->get(),
            TradeLog::query()->where('traded_at', '>=', $since)->selectRaw('DATE(traded_at) as d, COUNT(*) as c')->groupBy('d')->get(),
        ];

        foreach ($queries as $rows) {
            foreach ($rows as $row) {
                $key = (string) $row->d;
                if ($key !== '') {
                    $countsByDate[$key] = ($countsByDate[$key] ?? 0) + (int) $row->c;
                }
            }
        }

        $todayKey = $current->format('Y-m-d');
        $activeTodayCount = $countsByDate[$todayKey] ?? 0;

        $heatmap = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $current->copy()->subDays($i);
            $key = $day->format('Y-m-d');
            $count = $countsByDate[$key] ?? 0;
            $level = match (true) {
                $count >= 4 => 3,
                $count >= 2 => 2,
                $count >= 1 => 1,
                default => 0,
            };
            $heatmap[] = [
                'date' => $day->format('d M'),
                'count' => $count,
                'level' => $level,
            ];
        }

        // Streak counts consecutive days active ending today (or yesterday if today hasn't logged yet)
        $streakDays = 0;
        $cursor = ($countsByDate[$todayKey] ?? 0) > 0
            ? $current->copy()->startOfDay()
            : $current->copy()->subDay()->startOfDay();

        for ($step = 0; $step < 14; $step++) {
            $k = $cursor->format('Y-m-d');
            if (($countsByDate[$k] ?? 0) > 0) {
                $streakDays++;
                $cursor->subDay();
            } else {
                break;
            }
        }

        $overdueCount = Task::query()->pending()->where('deadline', '<', $current)->count();
        $attendedTodayCount = CourseAttendance::query()
            ->whereBetween('attended_at', [$current->copy()->startOfDay(), $current->copy()->endOfDay()])
            ->count();

        $score = 20;
        $hints = [];

        if ($overdueCount === 0) {
            $score += 20;
        } else {
            $hints[] = "{$overdueCount} tugas melewati deadline";
        }

        if ($budgetWithinLimit) {
            $score += 20;
        } else {
            $hints[] = 'budget harian melebihi batas';
        }

        if ($classesTodayCount === 0 || $attendedTodayCount > 0) {
            $score += 20;
        } else {
            $hints[] = "{$classesTodayCount} kelas hari ini belum absen";
        }

        if ($bettaDueRemaining === 0) {
            $score += 10;
        } else {
            $hints[] = "{$bettaDueRemaining} tank cupang belum dirawat";
        }

        if ($activeTodayCount > 0) {
            $score += 10;
        } else {
            $hints[] = 'catat minimal 1 aktivitas hari ini';
        }

        $dailyHint = $hints === []
            ? 'Semua target harian terjaga rapi hari ini.'
            : 'Fokus berikutnya: '.implode(' • ', array_slice($hints, 0, 2)).'.';

        return [
            'greeting' => $greeting,
            'quote' => $quote,
            'daily_score' => min(100, max(0, $score)),
            'daily_hint' => $dailyHint,
            'streak_days' => $streakDays,
            'active_today_count' => $activeTodayCount,
            'heatmap_14d' => $heatmap,
        ];
    }

    /**
     * Tarik snapshot live antrean & stok dari rok-db (web1) secara ringan.
     *
     * @return array<string, mixed>|null
     */
    protected function fetchRokDbLiveSnapshot(): ?array
    {
        $url = trim((string) config('services.rok_db.summary_url'));
        $secret = trim((string) config('services.rok_db.secret'));
        if ($url === '' || $secret === '') {
            return null;
        }

        try {
            $resp = Http::withHeaders(['X-Bot-Secret' => $secret])
                ->connectTimeout(3)
                ->timeout(10)
                ->get($url);

            if ($resp->successful()) {
                $data = $resp->json();
                return is_array($data) && ! empty($data['ok']) ? $data : null;
            }
        } catch (Throwable) {
        }

        return null;
    }

}
