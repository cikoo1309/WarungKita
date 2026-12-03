<?php

namespace Database\Factories;

use App\Models\StockItem;
use App\Models\StockItemUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItemUnit>
 */
class StockItemUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = fake()->randomElement(['g', 'ml', 'pcs']);

        return [
            'stock_item_id' => StockItem::factory(),
            'unit_code' => $unit,
            'unit_label' => $unit,
            'conversion_factor_to_base' => 1,
            'is_base_unit' => true,
            'is_active' => true,
        ];
    }
}
