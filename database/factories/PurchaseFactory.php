<?php

namespace Database\Factories;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'user_id' => User::factory()->admin(),
            'invoice_number' => fake()->unique()->numerify('PO-######-####'),
            'status' => PurchaseStatus::Draft,
            'purchased_at' => now(),
            'subtotal' => 0,
            'total_amount' => 0,
            'notes' => null,
            'posted_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    public function posted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::Posted,
            'posted_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PurchaseStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Dibatalkan untuk pengujian.',
        ]);
    }
}
