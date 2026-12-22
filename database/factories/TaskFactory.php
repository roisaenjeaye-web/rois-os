<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_uid' => null,
            'title' => fake()->sentence(4),
            'source' => fake()->randomElement([Task::SOURCE_KULIAH, Task::SOURCE_PRIBADI]),
            'deadline' => now()->addDays(2),
            'status' => Task::STATUS_PENDING,
            'link' => null,
            'reminded_level' => 0,
        ];
    }
}
