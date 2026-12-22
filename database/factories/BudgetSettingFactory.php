<?php

namespace Database\Factories;

use App\Models\BudgetSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetSetting>
 */
class BudgetSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'daily_limit' => BudgetSetting::DEFAULT_DAILY_LIMIT,
            'weekly_limit' => BudgetSetting::DEFAULT_WEEKLY_LIMIT,
            'monthly_limit' => BudgetSetting::DEFAULT_MONTHLY_LIMIT,
            'big_expense_threshold' => BudgetSetting::DEFAULT_BIG_EXPENSE_THRESHOLD,
        ];
    }
}
