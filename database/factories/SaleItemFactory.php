<?php

namespace Database\Factories;

use App\Enums\CostStatus;
use App\Enums\ProductTrackingMode;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleItem>
 */
class SaleItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = fake()->numberBetween(5, 100) * 1000;

        return [
            'sale_id' => Sale::factory(),
            'product_id' => Product::factory(),
            'product_name' => fake()->words(3, true),
            'product_sku' => fake()->optional()->bothify('SKU-####'),
            'stock_tracking_mode' => ProductTrackingMode::NotTracked,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => 0,
            'subtotal' => $quantity * $unitPrice,
            'unit_cost_snapshot' => null,
            'cogs_status' => CostStatus::Unknown,
        ];
    }
}
