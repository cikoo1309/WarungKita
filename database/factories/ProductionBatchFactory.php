<?php

namespace Database\Factories;

use App\Enums\CostStatus;
use App\Enums\ProductionStatus;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionBatch>
 */
class ProductionBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::factory()->finishedStock()->create();

        return [
            'product_id' => $product->id,
            'output_stock_item_id' => $product->stock_item_id,
            'user_id' => User::factory(),
            'quantity_produced' => fake()->numberBetween(1, 50),
            'status' => ProductionStatus::Posted,
            'produced_at' => now(),
            'total_material_cost' => null,
            'estimated_unit_cost' => null,
            'cost_status' => CostStatus::Unknown,
            'notes' => null,
        ];
    }

    public function reversed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductionStatus::Reversed,
            'reversed_at' => now(),
        ]);
    }
}
