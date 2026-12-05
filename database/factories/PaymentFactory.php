<?php

namespace Database\Factories;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(5, 200) * 1000;

        return [
            'sale_id' => Sale::factory(),
            'user_id' => User::factory(),
            'cash_session_id' => null,
            'method' => PaymentMethod::Cash,
            'amount' => $amount,
            'amount_received' => $amount,
            'change_amount' => 0,
            'reference_number' => null,
            'confirmation_status' => PaymentConfirmationStatus::Confirmed,
            'confirmed_by' => User::factory(),
            'confirmed_at' => now(),
            'paid_at' => now(),
        ];
    }
}
