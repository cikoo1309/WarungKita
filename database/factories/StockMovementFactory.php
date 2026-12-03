<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $before = fake()->randomFloat(4, 0, 100);
        $delta = fake()->randomFloat(4, 0.1, 10);

        return [
            'stock_item_id' => StockItem::factory(),
            'user_id' => User::factory()->admin(),
            'movement_type' => StockMovementType::Adjustment,
            'quantity_delta' => $delta,
            'balance_before' => $before,
            'balance_after' => $before + $delta,
            'unit_cost_snapshot' => null,
            'reason_code' => null,
            'notes' => null,
            'reference_type' => null,
            'reference_id' => null,
            'created_at' => now(),
        ];
    }
}
