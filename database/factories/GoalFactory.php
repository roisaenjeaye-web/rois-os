<?php

namespace Database\Factories;

use App\Models\Goal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => Goal::CATEGORY_FINANCE,
            'title' => 'Dana Darurat 10 Juta',
            'target_value' => 10000000,
            'current_value' => 2500000,
            'unit' => 'Rp',
            'target_date' => now('Asia/Jakarta')->addMonths(6)->toDateString(),
            'status' => Goal::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
