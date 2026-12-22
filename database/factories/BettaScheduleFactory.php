<?php

namespace Database\Factories;

use App\Models\BettaSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BettaSchedule>
 */
class BettaScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tank_name' => 'Tank '.fake()->randomElement(['Alpha', 'Beta', 'Karantina 1', 'Kultur Jentik']),
            'activity' => fake()->randomElement(array_keys(BettaSchedule::ACTIVITIES)),
            'schedule_type' => BettaSchedule::TYPE_INTERVAL,
            'schedule_value' => '3',
            'last_done_at' => null,
            'notes' => null,
            'is_active' => true,
        ];
    }
}
