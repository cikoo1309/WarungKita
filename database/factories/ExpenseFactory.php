<?php

namespace Database\Factories;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_category_id' => ExpenseCategory::factory(),
            'user_id' => User::factory()->admin(),
            'cash_session_id' => null,
            'description' => fake()->sentence(),
            'amount' => fake()->numberBetween(1, 20) * 5000,
            'expense_date' => now()->toDateString(),
            'paid_at' => now(),
            'payment_method' => PaymentMethod::Cash,
            'status' => ExpenseStatus::Posted,
            'voided_at' => null,
            'voided_by' => null,
            'void_reason' => null,
            'notes' => null,
        ];
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExpenseStatus::Void,
            'voided_at' => now(),
            'voided_by' => User::factory()->admin(),
            'void_reason' => 'Dibatalkan untuk pengujian.',
        ]);
    }
}
