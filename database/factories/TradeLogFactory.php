<?php

namespace Database\Factories;

use App\Models\TradeLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeLog>
 */
class TradeLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $result = fake()->randomElement([TradeLog::RESULT_WIN, TradeLog::RESULT_LOSS, TradeLog::RESULT_BE]);
        $pnl = match ($result) {
            TradeLog::RESULT_WIN => fake()->randomFloat(2, 10, 150),
            TradeLog::RESULT_LOSS => -1 * fake()->randomFloat(2, 10, 80),
            default => 0.00,
        };

        return [
            'pair' => 'XAUUSD',
            'result' => $result,
            'pnl_amount' => $pnl,
            'notes' => fake()->optional()->sentence(4),
            'traded_at' => now(),
        ];
    }
}
