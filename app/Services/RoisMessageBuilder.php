<?php

namespace App\Services;

use App\Models\BettaSchedule;
use App\Models\ClassSchedule;
use App\Models\Task;
use App\Models\TradeLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RoisMessageBuilder
{
    public function __construct(
        protected BudgetService $budget,
        protected StudentLifeService $studentLife,
    ) {}

    /**
     * @return array{text: string, reply_markup: ?array<string, mixed>}
     */
    public function buildPendingTasksMessage(?string $banner = null): array
    {
        $tasks = Task::query()
            ->pending()
            ->orderBy('deadline')
            ->limit(10)
            ->get();

        $lines = [];
        if ($banner !== null) {
            $lines[] = $banner;
            $lines[] = '';
        }

        $lines[] = '📋 <b>Daftar Tugas Pending</b>';

        if ($tasks->isEmpty()) {
            $lines[] = 'Semua tugas sudah beres! Tidak ada tugas pending.';

            return [
                'text' => implode("\n", $lines),
                'reply_markup' => ['inline_keyboard' => []],
            ];
        }

        $buttons = [];
        foreach ($tasks as $task) {
            $deadline = $task->deadline->timezone('Asia/Jakarta');
            $isOverdue = $deadline->isPast();
            $badge = $isOverdue ? '🔴' : ($deadline->isToday() ? '🟠' : '🟡');
            $sourceLabel = $task->sourceLabel();

            $line = sprintf(
                '%s <b>#%d</b> [%s] %s — <code>%s WIB</code>',
                $badge,
                $task->id,
                $sourceLabel,
                TelegramService::escape($task->title),
                $deadline->format('d M H:i')
            );

            if (! empty($task->link)) {
                $line .= ' (<a href="'.TelegramService::escape($task->link).'">Link</a>)';
            }

            $lines[] = $line;

            $buttons[] = [
                ['text' => "✅ Selesai #{$task->id}", 'callback_data' => "done_task:{$task->id}"],
                ['text' => "🗑️ Hapus #{$task->id}", 'callback_data' => "del_task:{$task->id}"],
            ];
        }

        return [
            'text' => implode("\n", $lines),
            'reply_markup' => ['inline_keyboard' => $buttons],
        ];
    }

    /**
     * @return array{text: string, reply_markup: ?array<string, mixed>}
     */
    public function buildBettaTodayMessage(?CarbonInterface $now = null, ?string $banner = null): array
    {
        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $activeSchedules = BettaSchedule::query()->active()->orderBy('id')->get();

        $dueToday = $activeSchedules->filter(fn (BettaSchedule $item): bool => $item->isDueOn($today))->values();
        $doneToday = $activeSchedules->filter(fn (BettaSchedule $item): bool => $item->isDoneToday($today))->values();

        $lines = [];
        if ($banner !== null) {
            $lines[] = $banner;
            $lines[] = '';
        }

        $lines[] = '🐟 <b>Jadwal Perawatan Cupang Hari Ini</b> ('.$today->format('d M Y').')';

        $buttons = [];
        if ($dueToday->isEmpty()) {
            $lines[] = 'Tidak ada perawatan cupang yang jatuh tempo saat ini.';
        } else {
            foreach ($dueToday as $betta) {
                $line = sprintf(
                    '• <b>%s</b> — %s',
                    TelegramService::escape($betta->tank_name),
                    TelegramService::escape($betta->activityLabel())
                );
                if (! empty($betta->notes)) {
                    $line .= ' <i>('.TelegramService::escape($betta->notes).')</i>';
                }
                $lines[] = $line;

                $buttons[] = [
                    [
                        'text' => "✅ Sudah ({$betta->tank_name}: {$betta->activityLabel()})",
                        'callback_data' => "done_betta:{$betta->id}",
                    ],
                ];
            }
        }

        if ($doneToday->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '<b>Sudah dikerjakan hari ini:</b>';
            foreach ($doneToday as $betta) {
                $lines[] = sprintf(
                    '✅ %s — %s (%s WIB)',
                    TelegramService::escape($betta->tank_name),
                    TelegramService::escape($betta->activityLabel()),
                    $betta->last_done_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-'
                );
            }
        }

        return [
            'text' => implode("\n", $lines),
            'reply_markup' => ['inline_keyboard' => $buttons],
        ];
    }

    /**
     * @param  array{configured: bool, total_events: int, created: int, updated: int, skipped: int}|null  $syncSummary
     * @param  array{configured: bool, courses: int, created: int, updated: int, skipped: int}|null  $gcrSummary
     * @return array{text: string, reply_markup: ?array<string, mixed>, upcoming_task_ids: list<int>, level_1_ids: list<int>, level_2_ids: list<int>}
     */
    public function buildMorningBriefing(
        ?array $syncSummary = null,
        ?CarbonInterface $now = null,
        ?array $gcrSummary = null,
    ): array {
        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $canonicalDay = mb_strtolower($today->englishDayOfWeek);
        $dayLabel = ClassSchedule::DAY_LABELS[$canonicalDay] ?? $today->englishDayOfWeek;

        $classes = ClassSchedule::query()
            ->active()
            ->forDay($canonicalDay)
            ->orderBy('start_time')
            ->get();

        $upcomingTasks = Task::query()
            ->pending()
            ->where('deadline', '<=', $today->copy()->addDays(3)->endOfDay())
            ->orderBy('deadline')
            ->get();

        $bettaDue = BettaSchedule::query()
            ->active()
            ->orderBy('id')
            ->get()
            ->filter(fn (BettaSchedule $item): bool => $item->isDueOn($today))
            ->values();

        $lines = [
            "☀️ <b>Morning Briefing rois-os — {$dayLabel}, {$today->format('d M Y')}</b>",
        ];

        if ($syncSummary !== null && ($syncSummary['configured'] ?? false)) {
            $lines[] = sprintf(
                '🔄 <i>Sync ICS: +%d baru, %d diperbarui</i>',
                $syncSummary['created'],
                $syncSummary['updated']
            );
        }

        if ($gcrSummary !== null && ($gcrSummary['configured'] ?? false)) {
            $lines[] = sprintf(
                '🎓 <i>Sync Google Classroom: +%d baru, %d diperbarui</i>',
                $gcrSummary['created'],
                $gcrSummary['updated']
            );
        }

        $lines[] = '';
        $lines[] = '📚 <b>Jadwal Kuliah Hari Ini</b>';
        if ($classes->isEmpty()) {
            $lines[] = '• Tidak ada jadwal kuliah hari ini.';
        } else {
            foreach ($classes as $class) {
                $start = mb_substr((string) $class->start_time, 0, 5);
                $end = mb_substr((string) $class->end_time, 0, 5);
                $room = ! empty($class->room_or_link)
                    ? ' — '.TelegramService::escape($class->room_or_link)
                    : '';
                $lines[] = "• <code>{$start}-{$end}</code> <b>".TelegramService::escape($class->course_name)."</b>{$room}";
            }
        }

        $lines[] = '';
        $lines[] = '📝 <b>Tugas Pending (Hari Ini s/d H-3)</b>';
        if ($upcomingTasks->isEmpty()) {
            $lines[] = '• Tidak ada deadline tugas dalam 3 hari ke depan.';
        } else {
            foreach ($upcomingTasks as $task) {
                $deadline = $task->deadline->timezone('Asia/Jakarta');
                $lines[] = sprintf(
                    '• <b>#%d</b> %s — <code>%s WIB</code>',
                    $task->id,
                    TelegramService::escape($task->title),
                    $deadline->format('d M H:i')
                );
            }
        }

        $lines[] = '';
        $lines[] = '🐟 <b>Perawatan Cupang Hari Ini</b>';
        $buttons = [];
        if ($bettaDue->isEmpty()) {
            $lines[] = '• Tidak ada jadwal cupang jatuh tempo hari ini.';
        } else {
            foreach ($bettaDue as $betta) {
                $lines[] = sprintf(
                    '• <b>%s</b> — %s',
                    TelegramService::escape($betta->tank_name),
                    TelegramService::escape($betta->activityLabel())
                );
                $buttons[] = [
                    [
                        'text' => "✅ Sudah ({$betta->tank_name}: {$betta->activityLabel()})",
                        'callback_data' => "done_betta:{$betta->id}",
                    ],
                ];
            }
        }

        $kingdomSummary = $this->studentLife->getKingdomSummary($today);
        if ($kingdomSummary['open_count'] > 0) {
            $lines[] = '';
            $lines[] = "👑 <b>Kingdom Jockey:</b> {$kingdomSummary['open_count']} order aktif menunggu proses.";
        }

        $level1Ids = [];
        $level2Ids = [];
        foreach ($upcomingTasks as $task) {
            if ($today->diffInHours($task->deadline, false) <= 24) {
                $level2Ids[] = $task->id;
            } else {
                $level1Ids[] = $task->id;
            }
        }

        return [
            'text' => implode("\n", $lines),
            'reply_markup' => $buttons !== [] ? ['inline_keyboard' => $buttons] : null,
            'upcoming_task_ids' => $upcomingTasks->pluck('id')->all(),
            'level_1_ids' => $level1Ids,
            'level_2_ids' => $level2Ids,
        ];
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return array{text: string, reply_markup: ?array<string, mixed>}
     */
    public function buildUrgentTasksMessage(Collection $tasks): array
    {
        $lines = [
            '🚨 <b>URGENT DEADLINE ALERT (&lt;= 3 Jam!)</b>',
            '',
        ];

        $buttons = [];
        foreach ($tasks as $task) {
            $deadline = $task->deadline->timezone('Asia/Jakarta');
            $lines[] = sprintf(
                '⏰ <b>#%d</b> [%s] %s — <code>%s WIB</code>',
                $task->id,
                $task->sourceLabel(),
                TelegramService::escape($task->title),
                $deadline->format('d M H:i')
            );

            $buttons[] = [
                ['text' => "✅ Selesai #{$task->id}", 'callback_data' => "done_task:{$task->id}"],
            ];
        }

        return [
            'text' => implode("\n", $lines),
            'reply_markup' => $buttons !== [] ? ['inline_keyboard' => $buttons] : null,
        ];
    }

    public function buildKeuanganSummaryMessage(?CarbonInterface $now = null): string
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dayStart = $target->copy()->startOfDay();
        $dayEnd = $target->copy()->endOfDay();

        $expenses = $this->budget->getExpensesBetween($dayStart, $dayEnd);
        $todayIncome = $this->budget->sumIncomeBetween($dayStart, $dayEnd);
        $usage = $this->budget->getUsageSummary($target);

        $lines = [
            "💳 <b>Ringkasan Keuangan Hari Ini</b> ({$target->format('d M Y')})",
            '',
            '💸 <b>Pengeluaran Hari Ini:</b>',
        ];

        if ($expenses->isEmpty()) {
            $lines[] = '• Belum ada pengeluaran hari ini.';
        } else {
            foreach ($expenses as $expense) {
                $time = $expense->logged_at->timezone('Asia/Jakarta')->format('H:i');
                $desc = TelegramService::escape($expense->category);
                if (! empty($expense->notes)) {
                    $desc .= ' — '.TelegramService::escape($expense->notes);
                }
                $lines[] = sprintf(
                    '• <code>%s WIB</code> - Rp %s (%s)',
                    $time,
                    number_format($expense->amount, 0, ',', '.'),
                    $desc
                );
            }
        }

        $lines[] = '';
        $lines[] = '• Total Keluar Hari Ini: <b>Rp '.number_format($usage['daily']['spent'], 0, ',', '.').'</b>';
        if ($todayIncome > 0) {
            $lines[] = '• Total Masuk Hari Ini: <b>Rp '.number_format($todayIncome, 0, ',', '.').'</b>';
        }

        $lines[] = '';
        $lines[] = '📊 <b>Sisa Budget Saat Ini:</b>';
        foreach (['daily', 'weekly', 'monthly'] as $periodKey) {
            $lines[] = $this->formatBudgetStatusLine($usage[$periodKey]);
        }

        return implode("\n", $lines);
    }

    public function buildNoonRecapMessage(?CarbonInterface $now = null): string
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dayStart = $target->copy()->startOfDay();
        $expenses = $this->budget->getExpensesBetween($dayStart, $target);
        $usage = $this->budget->getUsageSummary($target);
        $daily = $usage['daily'];

        $lines = [
            "🕛 <b>Cek Budget Siang (12:00 WIB)</b> — {$target->format('d M Y')}",
            '',
            '💸 <b>Pengeluaran Pagi s/d Siang:</b>',
        ];

        if ($expenses->isEmpty()) {
            $lines[] = '• Rp 0 (Belum ada pengeluaran dari pagi sampai siang ini 👏)';
        } else {
            foreach ($expenses as $expense) {
                $time = $expense->logged_at->timezone('Asia/Jakarta')->format('H:i');
                $desc = TelegramService::escape($expense->category);
                if (! empty($expense->notes)) {
                    $desc .= ' — '.TelegramService::escape($expense->notes);
                }
                $lines[] = sprintf(
                    '• <code>%s WIB</code> - Rp %s (%s)',
                    $time,
                    number_format($expense->amount, 0, ',', '.'),
                    $desc
                );
            }
        }

        $lines[] = '';
        $lines[] = '• Total Keluar Hari Ini: <b>Rp '.number_format($daily['spent'], 0, ',', '.').'</b> / Rp '.number_format($daily['limit'], 0, ',', '.')." ({$daily['percentage']}%)";

        if ($daily['over_by'] > 0) {
            $lines[] = '🚨 <b>Status: OVER BUDGET Rp '.number_format($daily['over_by'], 0, ',', '.').'!</b> Tahan pengeluaran sampai besok.';
        } else {
            $lines[] = '💡 <b>Sisa Jatah Hari Ini: Rp '.number_format($daily['remaining'], 0, ',', '.').'</b> (atur ritme sampai malam!)';
        }

        return implode("\n", $lines);
    }

    public function buildWeeklyRecapMessage(?CarbonInterface $now = null): string
    {
        $end = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $start = $end->copy()->subDays(7);

        $income = $this->budget->sumIncomeBetween($start, $end);
        $expense = $this->budget->sumExpensesBetween($start, $end);
        $netCashflow = $income - $expense;

        $settings = $this->budget->settings();
        $weeklyMetric = $this->budget->buildPeriodMetric($expense, $settings->weekly_limit, 'Mingguan');
        $topCategories = $this->budget->getTopExpenseCategories($start, $end, 3);

        $trades = TradeLog::query()
            ->whereBetween('traded_at', [$start, $end])
            ->get();

        $totalTrades = $trades->count();
        $wins = $trades->where('result', TradeLog::RESULT_WIN)->count();
        $losses = $trades->where('result', TradeLog::RESULT_LOSS)->count();
        $bes = $trades->where('result', TradeLog::RESULT_BE)->count();
        $totalPnl = (float) $trades->sum('pnl_amount');
        $winRate = $totalTrades > 0 ? round(($wins / $totalTrades) * 100, 1) : 0.0;

        $completedTasks = Task::query()
            ->done()
            ->whereBetween('updated_at', [$start, $end])
            ->count();

        $pnlSign = $totalPnl >= 0 ? '+' : '';
        $netSign = $netCashflow >= 0 ? '+' : '';

        $lines = [
            "📊 <b>Rekap Mingguan rois-os</b> ({$start->format('d M')} - {$end->format('d M Y')})",
            '',
            '💰 <b>Cashflow 7 Hari Terakhir</b>',
            '• Pemasukan: Rp '.number_format($income, 0, ',', '.'),
            '• Pengeluaran: Rp '.number_format($expense, 0, ',', '.'),
            "• Net Cashflow: <b>{$netSign}Rp ".number_format($netCashflow, 0, ',', '.').'</b>',
            '• '.$this->formatBudgetStatusLine($weeklyMetric),
        ];

        if ($topCategories->isNotEmpty()) {
            $lines[] = '• Top Kategori Boros:';
            foreach ($topCategories as $index => $cat) {
                $lines[] = sprintf(
                    '   %d. %s — Rp %s',
                    $index + 1,
                    TelegramService::escape((string) $cat->category),
                    number_format((int) $cat->total_amount, 0, ',', '.')
                );
            }
        }

        $lines[] = '';
        $lines[] = '📈 <b>Jurnal Trading (7 Hari)</b>';
        $lines[] = "• Total Trade: {$totalTrades} (W: {$wins} | L: {$losses} | BE: {$bes})";
        $lines[] = "• Win-Rate: <b>{$winRate}%</b>";
        $lines[] = "• Total PnL: <b>{$pnlSign}".number_format($totalPnl, 2, '.', ',').'</b>';
        $lines[] = '';
        $lines[] = '✅ <b>Produktivitas Tugas</b>';
        $lines[] = "• Tugas Selesai Minggu Ini: <b>{$completedTasks}</b>";

        $lifestyle = $this->studentLife->getLifestyleSummary($end)['week'];
        $lines[] = '';
        $lines[] = '🏋️ <b>Life Balance Minggu Ini</b>';
        $lines[] = "• Workout: <b>{$lifestyle['workout_sessions']}x</b> ({$lifestyle['workout_minutes']} menit)";
        $lines[] = "• Gaming: <b>{$lifestyle['gaming_sessions']}x</b> ({$lifestyle['gaming_minutes']} menit)";

        $kingdom = $this->studentLife->getKingdomSummary($end);
        if ($kingdom['week_amount'] > 0 || $kingdom['open_count'] > 0) {
            $lines[] = '';
            $lines[] = '👑 <b>Kingdom Jockey</b>';
            $lines[] = '• Omzet Minggu Ini: <b>Rp '.number_format($kingdom['week_amount'], 0, ',', '.')."</b> ({$kingdom['open_count']} order aktif)";
        }

        $goalsSummary = $this->studentLife->getGoalsSummary();
        if ($goalsSummary['active_count'] > 0 || $goalsSummary['completed_count'] > 0) {
            $lines[] = '';
            $lines[] = '🎯 <b>Goals Uang &amp; Ilmu</b>';
            $lines[] = "• Aktif: <b>{$goalsSummary['active_count']}</b> | Tercapai: <b>{$goalsSummary['completed_count']}</b>";
            if ($goalsSummary['finance_target'] > 0) {
                $pct = round(($goalsSummary['finance_current'] / $goalsSummary['finance_target']) * 100, 1);
                $lines[] = '• Akumulasi Tabungan/Invest: Rp '.number_format($goalsSummary['finance_current'], 0, ',', '.')." ({$pct}%)";
            }
        }

        $attendanceWarnings = array_values(array_filter(
            $this->studentLife->getCourseAttendanceSummary($end),
            fn (array $course): bool => $course['is_warning']
        ));
        if ($attendanceWarnings !== []) {
            $lines[] = '';
            $lines[] = '⚠️ <b>Peringatan Absensi (&lt; 75%)</b>';
            foreach ($attendanceWarnings as $course) {
                $lines[] = sprintf(
                    '• %s: <b>%.1f%%</b> (%d/%d pertemuan)',
                    TelegramService::escape($course['course_name']),
                    $course['attendance_pct'],
                    $course['hadir'],
                    $course['total_recorded']
                );
            }
        }

        return implode("\n", $lines);
    }

    public function buildTodayOverviewMessage(?CarbonInterface $now = null): string
    {
        $today = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dayName = mb_strtolower($today->englishDayOfWeek);
        $dayLabel = ClassSchedule::DAY_LABELS[$dayName] ?? $today->englishDayOfWeek;

        $classes = ClassSchedule::query()->active()->forDay($dayName)->orderBy('start_time')->get();
        $pendingToday = Task::query()->pending()->where('deadline', '<=', $today->copy()->endOfDay())->orderBy('deadline')->get();
        $usage = $this->budget->getUsageSummary($today);
        $lifestyle = $this->studentLife->getLifestyleSummary($today)['today'];
        $kingdom = $this->studentLife->getKingdomSummary($today);

        $lines = [
            "⚡ <b>Command Center Hari Ini — {$dayLabel}, {$today->format('d M Y')}</b>",
            '',
            "📚 <b>Kuliah Hari Ini ({$classes->count()}):</b>",
        ];

        if ($classes->isEmpty()) {
            $lines[] = '• Tidak ada jadwal kuliah.';
        } else {
            foreach ($classes as $class) {
                $stats = $this->studentLife->getCourseStats($class->course_name, $class->id, $today);
                $badge = $stats['attended_today'] ? '✅' : '⏳';
                $lines[] = sprintf(
                    '%s <code>%s-%s</code> %s (Pertemuan %d/%d)',
                    $badge,
                    mb_substr((string) $class->start_time, 0, 5),
                    mb_substr((string) $class->end_time, 0, 5),
                    TelegramService::escape($class->course_name),
                    $stats['total_recorded'],
                    $stats['target_meetings']
                );
            }
        }

        $lines[] = '';
        $lines[] = "📝 <b>Deadline Hari Ini / Overdue:</b> {$pendingToday->count()} tugas";
        $lines[] = '💰 <b>Sisa Budget Harian:</b> Rp '.number_format($usage['daily']['remaining'], 0, ',', '.')." ({$usage['daily']['percentage']}% terpakai)";
        $lines[] = "🏋️ <b>Workout / Gaming Hari Ini:</b> {$lifestyle['workout_minutes']}m workout | {$lifestyle['gaming_minutes']}m gaming";
        $lines[] = "👑 <b>Kingdom Jockey:</b> {$kingdom['open_count']} order aktif | Hari ini: {$kingdom['today_count']} event";

        $goalsSummary = $this->studentLife->getGoalsSummary();
        $lines[] = "🎯 <b>Goals:</b> {$goalsSummary['active_count']} aktif ({$goalsSummary['completed_count']} tercapai)";

        return implode("\n", $lines);
    }

    public function buildMonthlyRecapMessage(?CarbonInterface $now = null): string
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $prevMonthStart = $target->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $target->copy()->subMonthNoOverflow()->endOfMonth();

        $income = $this->budget->sumIncomeBetween($prevMonthStart, $prevMonthEnd);
        $expense = $this->budget->sumExpensesBetween($prevMonthStart, $prevMonthEnd);
        $netCashflow = $income - $expense;

        $settings = $this->budget->settings();
        $monthlyMetric = $this->budget->buildPeriodMetric($expense, $settings->monthly_limit, 'Bulanan');
        $topCategories = $this->budget->getTopExpenseCategories($prevMonthStart, $prevMonthEnd, 3);
        $netSign = $netCashflow >= 0 ? '+' : '';

        $lines = [
            "🗓️ <b>Rekap Bulanan rois-os</b> ({$prevMonthStart->format('F Y')})",
            '',
            '💰 <b>Ringkasan Keuangan Bulan Lalu</b>',
            '• Total Pemasukan: Rp '.number_format($income, 0, ',', '.'),
            '• Total Pengeluaran: Rp '.number_format($expense, 0, ',', '.'),
            "• Net Cashflow: <b>{$netSign}Rp ".number_format($netCashflow, 0, ',', '.').'</b>',
            '• '.$this->formatBudgetStatusLine($monthlyMetric),
        ];

        if ($topCategories->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🔥 <b>Kategori Pengeluaran Terbesar</b>';
            foreach ($topCategories as $index => $cat) {
                $lines[] = sprintf(
                    '• #%d %s — <b>Rp %s</b>',
                    $index + 1,
                    TelegramService::escape((string) $cat->category),
                    number_format((int) $cat->total_amount, 0, ',', '.')
                );
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array{label: string, spent: int, limit: int, remaining: int, over_by: int, percentage: float, level: string}  $metric
     */
    protected function formatBudgetStatusLine(array $metric): string
    {
        $icon = match ($metric['level']) {
            'exceeded' => '🚨',
            'warning' => '🟡',
            default => '🟢',
        };

        $balanceLabel = $metric['over_by'] > 0
            ? 'Over Rp '.number_format($metric['over_by'], 0, ',', '.')
            : 'Sisa Rp '.number_format($metric['remaining'], 0, ',', '.');

        return sprintf(
            '%s %s: Rp %s / Rp %s (%.1f%% — <b>%s</b>)',
            $icon,
            $metric['label'],
            number_format($metric['spent'], 0, ',', '.'),
            number_format($metric['limit'], 0, ',', '.'),
            $metric['percentage'],
            $balanceLabel
        );
    }
}
