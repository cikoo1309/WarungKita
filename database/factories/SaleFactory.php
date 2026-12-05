<?php

namespace Database\Factories;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(5, 200) * 1000;

        return [
            'user_id' => User::factory(),
            'invoice_number' => 'INV-'.Str::upper(Str::random(12)),
            'subtotal' => $total,
            'discount_amount' => 0,
            'total_amount' => $total,
            'status' => SaleStatus::Completed,
            'sold_at' => now(),
            'idempotency_key' => null,
            'notes' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SaleStatus::Void,
            'voided_at' => now(),
            'void_reason' => 'Dibatalkan untuk pengujian.',
        ]);
    }
}
