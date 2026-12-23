<?php

namespace App\Services;

use App\Models\BudgetSetting;
use App\Models\Cashflow;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BudgetService
{
    public function settings(): BudgetSetting
    {
        return BudgetSetting::current();
    }

    /**
     * @return array{
     *     settings: BudgetSetting,
     *     daily: array{label: string, spent: int, limit: int, remaining: int, over_by: int, percentage: float, level: string},
     *     weekly: array{label: string, spent: int, limit: int, remaining: int, over_by: int, percentage: float, level: string},
     *     monthly: array{label: string, spent: int, limit: int, remaining: int, over_by: int, percentage: float, level: string}
     * }
     */
    public function getUsageSummary(?CarbonInterface $now = null): array
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $settings = $this->settings();

        $cacheBucket = Cache::store('array')->get('rois_budget_usage_cache', []);
        $cacheKey = $target->format('Y-m-d-H-i').'|'.$settings->id.'|'.$settings->daily_limit.'|'.$settings->weekly_limit.'|'.$settings->monthly_limit.'|'.$settings->big_expense_threshold;

        if (is_array($cacheBucket) && isset($cacheBucket['key']) && $cacheBucket['key'] === $cacheKey) {
            return $cacheBucket['value'];
        }

        $dayStart = $target->copy()->startOfDay()->format('Y-m-d H:i:s');
        $dayEnd = $target->copy()->endOfDay()->format('Y-m-d H:i:s');
        $weekStartObj = $target->copy()->startOfWeek();
        $weekEndObj = $target->copy()->endOfWeek();
        $monthStartObj = $target->copy()->startOfMonth();
        $monthEndObj = $target->copy()->endOfMonth();

        $minBound = $weekStartObj->lt($monthStartObj) ? $weekStartObj : $monthStartObj;
        $maxBound = $weekEndObj->gt($monthEndObj) ? $weekEndObj : $monthEndObj;

        $row = Cashflow::query()
            ->where('type', Cashflow::TYPE_EXPENSE)
            ->whereBetween('logged_at', [$minBound->format('Y-m-d H:i:s'), $maxBound->format('Y-m-d H:i:s')])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS daily_spent, '
                .'COALESCE(SUM(CASE WHEN logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS weekly_spent, '
                .'COALESCE(SUM(CASE WHEN logged_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS monthly_spent',
                [
                    $dayStart,
                    $dayEnd,
                    $weekStartObj->format('Y-m-d H:i:s'),
                    $weekEndObj->format('Y-m-d H:i:s'),
                    $monthStartObj->format('Y-m-d H:i:s'),
                    $monthEndObj->format('Y-m-d H:i:s'),
                ]
            )
            ->first();

        $dailySpent = (int) ($row?->daily_spent ?? 0);
        $weeklySpent = (int) ($row?->weekly_spent ?? 0);
        $monthlySpent = (int) ($row?->monthly_spent ?? 0);

        $summary = [
            'settings' => $settings,
            'daily' => $this->buildPeriodMetric($dailySpent, $settings->daily_limit, 'Harian'),
            'weekly' => $this->buildPeriodMetric($weeklySpent, $settings->weekly_limit, 'Mingguan'),
            'monthly' => $this->buildPeriodMetric($monthlySpent, $settings->monthly_limit, 'Bulanan'),
        ];

        Cache::store('array')->put('rois_budget_usage_cache', [
            'key' => $cacheKey,
            'value' => $summary,
        ], 60);

        return $summary;
    }

    /**
     * @return array{label: string, spent: int, limit: int, remaining: int, over_by: int, percentage: float, level: string}
     */
    public function buildPeriodMetric(int $spent, int $limit, string $label): array
    {
        $percentage = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
        $remaining = $limit - $spent;
        $overBy = max(0, $spent - $limit);

        $level = 'ok';
        if ($percentage >= 100.0) {
            $level = 'exceeded';
        } elseif ($percentage >= 80.0) {
            $level = 'warning';
        }

        return [
            'label' => $label,
            'spent' => $spent,
            'limit' => $limit,
            'remaining' => $remaining,
            'over_by' => $overBy,
            'percentage' => $percentage,
            'level' => $level,
        ];
    }

    /**
     * @return list<string>
     */
    public function buildInstantExpenseAlerts(Cashflow $cashflow, ?CarbonInterface $now = null): array
    {
        if ($cashflow->type !== Cashflow::TYPE_EXPENSE) {
            return [];
        }

        $usage = $this->getUsageSummary($now);
        $settings = $usage['settings'];
        $alerts = [];

        if ($cashflow->amount >= $settings->big_expense_threshold) {
            $alerts[] = sprintf(
                '⚠️ <b>PERINGATAN: Pengeluaran besar mendadak Rp %s!</b> (Batas transaksi: Rp %s)',
                number_format($cashflow->amount, 0, ',', '.'),
                number_format($settings->big_expense_threshold, 0, ',', '.')
            );
        }

        foreach (['daily', 'weekly', 'monthly'] as $periodKey) {
            $metric = $usage[$periodKey];

            if ($metric['level'] === 'exceeded') {
                $alerts[] = sprintf(
                    '🚨 <b>Limit %s JEBOL (%.1f%%)!</b> Terpakai Rp %s / Rp %s (Over: <b>Rp %s</b>)',
                    $metric['label'],
                    $metric['percentage'],
                    number_format($metric['spent'], 0, ',', '.'),
                    number_format($metric['limit'], 0, ',', '.'),
                    number_format($metric['over_by'], 0, ',', '.')
                );
            } elseif ($metric['level'] === 'warning') {
                $alerts[] = sprintf(
                    '🟡 <b>Limit %s Hampir Habis (%.1f%%)!</b> Terpakai Rp %s / Rp %s (Sisa: <b>Rp %s</b>)',
                    $metric['label'],
                    $metric['percentage'],
                    number_format($metric['spent'], 0, ',', '.'),
                    number_format($metric['limit'], 0, ',', '.'),
                    number_format($metric['remaining'], 0, ',', '.')
                );
            }
        }

        if ($usage['daily']['level'] === 'ok') {
            $alerts[] = sprintf(
                '💡 Sisa budget harian: <b>Rp %s</b> (%.1f%% terpakai)',
                number_format($usage['daily']['remaining'], 0, ',', '.'),
                $usage['daily']['percentage']
            );
        }

        return $alerts;
    }

    public function determineNotificationLevel(Cashflow $cashflow, ?CarbonInterface $now = null): string
    {
        if ($cashflow->type !== Cashflow::TYPE_EXPENSE) {
            return 'normal';
        }

        $usage = $this->getUsageSummary($now);

        if ($cashflow->amount >= $usage['settings']->big_expense_threshold) {
            return 'urgent';
        }

        foreach (['daily', 'weekly', 'monthly'] as $periodKey) {
            if ($usage[$periodKey]['level'] === 'exceeded') {
                return 'urgent';
            }
        }

        return 'normal';
    }

    /**
     * @param  Collection<int, Cashflow>  $allCashflows
     * @return array<string, mixed>
     */
    public function getCashflowAnalytics(Collection $allCashflows, ?CarbonInterface $now = null): array
    {
        $target = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $monthStart = $target->copy()->startOfMonth();
        $monthEnd = $target->copy()->endOfMonth();

        $byDate = [];
        $byMonth = [];

        foreach ($allCashflows as $item) {
            $logged = $item->logged_at->copy()->timezone('Asia/Jakarta');
            $dayKey = $logged->format('Y-m-d');
            $monthKey = $logged->format('Y-m');
            $bucketType = $item->type === Cashflow::TYPE_INCOME ? 'income' : 'expense';

            $byDate[$dayKey][$bucketType] = ($byDate[$dayKey][$bucketType] ?? 0) + (int) $item->amount;
            $byMonth[$monthKey][$bucketType] = ($byMonth[$monthKey][$bucketType] ?? 0) + (int) $item->amount;
        }

        $series7d = $this->buildDailySeries($byDate, $target, 7, 'd M');
        $series30d = $this->buildDailySeries($byDate, $target, 30, 'd/m');
        $series6m = $this->buildMonthlySeries($byMonth, $target, 6);

        $monthItems = $allCashflows->filter(
            fn (Cashflow $item): bool => $item->logged_at->copy()->timezone('Asia/Jakarta')->betweenIncluded($monthStart, $monthEnd)
        );
        $monthExpenses = $monthItems->where('type', Cashflow::TYPE_EXPENSE);

        $monthIncome = (int) $monthItems->where('type', Cashflow::TYPE_INCOME)->sum('amount');
        $monthExpense = (int) $monthExpenses->sum('amount');
        $savingRate = $monthIncome > 0
            ? round((($monthIncome - $monthExpense) / $monthIncome) * 100, 1)
            : 0.0;
        $avgDailyExpense = (int) round($monthExpense / max(1, $target->day));

        $largest = $monthExpenses->sortByDesc('amount')->first();
        $palette = ['#3A86C8', '#2BA878', '#D98E2B', '#6D74C7', '#D35A5A'];

        $topCategories = $monthExpenses
            ->groupBy('category')
            ->map(fn (Collection $rows, string $category): array => [
                'category' => $category,
                'amount' => (int) $rows->sum('amount'),
                'count' => $rows->count(),
            ])
            ->sortByDesc('amount')
            ->values()
            ->take(5)
            ->map(function (array $row, int $idx) use ($monthExpense, $palette): array {
                $row['percentage'] = $monthExpense > 0
                    ? round(($row['amount'] / $monthExpense) * 100, 1)
                    : 0.0;
                $row['color'] = $palette[$idx % count($palette)];

                return $row;
            })
            ->all();

        return [
            'series' => [
                '7d' => $series7d,
                '30d' => $series30d,
                '6m' => $series6m,
            ],
            'stats' => [
                'month_income' => $monthIncome,
                'month_expense' => $monthExpense,
                'month_net' => $monthIncome - $monthExpense,
                'saving_rate' => $savingRate,
                'avg_daily_expense' => $avgDailyExpense,
                'tx_count_month' => $monthItems->count(),
                'largest_expense' => $largest !== null ? [
                    'amount' => (int) $largest->amount,
                    'category' => $largest->category,
                    'notes' => $largest->notes,
                ] : null,
            ],
            'top_categories' => $topCategories,
        ];
    }

    /**
     * @param  array<string, array{income?: int, expense?: int}>  $byDate
     * @return array{labels: list<string>, income: list<int>, expense: list<int>, total_income: int, total_expense: int, net: int}
     */
    protected function buildDailySeries(array $byDate, Carbon $end, int $days, string $labelFormat): array
    {
        $labels = [];
        $income = [];
        $expense = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $end->copy()->subDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format($labelFormat);
            $income[] = (int) ($byDate[$key]['income'] ?? 0);
            $expense[] = (int) ($byDate[$key]['expense'] ?? 0);
        }

        $totalIncome = array_sum($income);
        $totalExpense = array_sum($expense);

        return [
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net' => $totalIncome - $totalExpense,
        ];
    }

    /**
     * @param  array<string, array{income?: int, expense?: int}>  $byMonth
     * @return array{labels: list<string>, income: list<int>, expense: list<int>, total_income: int, total_expense: int, net: int}
     */
    protected function buildMonthlySeries(array $byMonth, Carbon $end, int $months): array
    {
        $labels = [];
        $income = [];
        $expense = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = $end->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $key = $month->format('Y-m');
            $labels[] = $month->format('M Y');
            $income[] = (int) ($byMonth[$key]['income'] ?? 0);
            $expense[] = (int) ($byMonth[$key]['expense'] ?? 0);
        }

        $totalIncome = array_sum($income);
        $totalExpense = array_sum($expense);

        return [
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net' => $totalIncome - $totalExpense,
        ];
    }

    public function sumExpensesBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) Cashflow::query()
            ->where('type', Cashflow::TYPE_EXPENSE)
            ->whereBetween('logged_at', [$start, $end])
            ->sum('amount');
    }

    public function sumIncomeBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) Cashflow::query()
            ->where('type', Cashflow::TYPE_INCOME)
            ->whereBetween('logged_at', [$start, $end])
            ->sum('amount');
    }

    /**
     * @return Collection<int, Cashflow>
     */
    public function getExpensesBetween(CarbonInterface $start, CarbonInterface $end): Collection
    {
        return Cashflow::query()
            ->where('type', Cashflow::TYPE_EXPENSE)
            ->whereBetween('logged_at', [$start, $end])
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, object{category: string, total_amount: int|string}>
     */
    public function getTopExpenseCategories(CarbonInterface $start, CarbonInterface $end, int $limit = 3): Collection
    {
        return Cashflow::query()
            ->selectRaw('category, SUM(amount) as total_amount')
            ->where('type', Cashflow::TYPE_EXPENSE)
            ->whereBetween('logged_at', [$start, $end])
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->limit($limit)
            ->get();
    }
}
