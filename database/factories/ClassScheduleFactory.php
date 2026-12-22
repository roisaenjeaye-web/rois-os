<?php

namespace Database\Factories;

use App\Models\ClassSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'day_of_week' => fake()->randomElement(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']),
            'course_name' => fake()->words(3, true),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'room_or_link' => 'Ruang 301',
            'is_active' => true,
        ];
    }
}
