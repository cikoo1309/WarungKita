<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = '1.0000';
        $factor = '1.0000';
        $unitCost = '10.00';
        $baseQuantity = '1.0000';

        return [
            'purchase_id' => Purchase::factory(),
            'stock_item_id' => StockItem::factory(),
            'input_quantity' => $quantity,
            'input_unit_code' => 'g',
            'conversion_factor_to_base' => $factor,
            'base_quantity' => $baseQuantity,
            'unit_cost_input' => $unitCost,
            'unit_cost_per_base' => '10.000000',
            'subtotal' => '10.00',
        ];
    }
}
