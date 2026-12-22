<?php

namespace Database\Factories;

use App\Models\Cashflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cashflow>
 */
class CashflowFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement([Cashflow::TYPE_INCOME, Cashflow::TYPE_EXPENSE]),
            'category' => fake()->randomElement(['Makan', 'Transport', 'Gaji', 'Freelance', 'Cupang']),
            'amount' => fake()->numberBetween(15000, 500000),
            'notes' => fake()->optional()->sentence(3),
            'logged_at' => now(),
        ];
    }
}
