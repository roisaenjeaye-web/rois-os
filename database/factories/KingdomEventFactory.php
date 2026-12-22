<?php

namespace Database\Factories;

use App\Models\KingdomEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KingdomEvent>
 */
class KingdomEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_ref' => 'kj-'.fake()->unique()->numerify('####'),
            'event_type' => 'new_order',
            'title' => 'Joki Rank Order #'.fake()->numerify('###'),
            'amount' => 150000,
            'status' => KingdomEvent::STATUS_OPEN,
            'payload_url' => null,
            'notes' => null,
            'occurred_at' => now('Asia/Jakarta'),
        ];
    }
}
