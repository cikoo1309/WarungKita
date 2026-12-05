<?php

namespace Database\Factories;

use App\Models\IdempotencyRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IdempotencyRecord>
 */
class IdempotencyRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => 'sale.checkout',
            'key' => (string) Str::uuid(),
            'request_hash' => hash('sha256', fake()->uuid()),
            'response_type' => null,
            'response_id' => null,
            'response_payload' => null,
        ];
    }
}
