<?php

namespace Database\Factories;

use App\Models\LifestyleLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LifestyleLog>
 */
class LifestyleLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement([LifestyleLog::CATEGORY_WORKOUT, LifestyleLog::CATEGORY_GAMING]),
            'activity' => 'Push Day',
            'duration_minutes' => 45,
            'notes' => null,
            'logged_at' => now('Asia/Jakarta'),
        ];
    }
}
