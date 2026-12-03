<?php

namespace Database\Factories;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchasePayment>
 */
class PurchasePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'user_id' => User::factory()->admin(),
            'cash_session_id' => null,
            'method' => PaymentMethod::Cash,
            'amount' => '10.00',
            'paid_at' => now(),
            'reference_number' => null,
            'confirmation_status' => PaymentConfirmationStatus::Confirmed,
            'confirmed_by' => User::factory()->admin(),
            'confirmed_at' => now(),
            'notes' => null,
        ];
    }

    public function reversed(): static
    {
        return $this->state(fn (array $attributes) => [
            'confirmation_status' => PaymentConfirmationStatus::Reversed,
        ]);
    }
}
