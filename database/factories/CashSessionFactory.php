<?php

namespace Database\Factories;

use App\Enums\CashSessionStatus;
use App\Models\CashSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashSession>
 */
class CashSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'opened_by' => User::factory()->admin(),
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => CashSessionStatus::Open,
            'closed_by' => null,
            'closed_at' => null,
            'expected_cash_at_close' => null,
            'counted_cash' => null,
            'cash_difference' => null,
            'notes' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CashSessionStatus::Closed,
            'closed_by' => User::factory()->admin(),
            'closed_at' => now(),
        ]);
    }
}
