<?php

namespace Database\Factories;

use App\Models\PurchasePayment;
use App\Models\PurchasePaymentReversal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchasePaymentReversal>
 */
class PurchasePaymentReversalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_payment_id' => PurchasePayment::factory(),
            'reversed_by' => User::factory()->admin(),
            'cash_session_id' => null,
            'amount' => '10.00',
            'reason' => 'Pembayaran dicatat ganda.',
            'reversed_at' => now(),
        ];
    }
}
