<?php

namespace Database\Factories;

use App\Models\ProductionBatch;
use App\Models\ProductionConsumption;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionConsumption>
 */
class ProductionConsumptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 100);

        return [
            'production_batch_id' => ProductionBatch::factory(),
            'ingredient_stock_item_id' => StockItem::factory()->ingredient(),
            'input_quantity' => $quantity,
            'input_unit_code' => 'g',
            'conversion_factor_to_base' => 1,
            'base_quantity' => $quantity,
            'unit_cost_snapshot' => null,
            'line_cost' => null,
        ];
    }
}
