<?php

namespace Database\Factories;

use App\Enums\ProductTrackingMode;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'stock_item_id' => null,
            'sku' => Str::upper(Str::slug($name, '-')),
            'name' => Str::title($name),
            'description' => fake()->optional()->sentence(),
            'selling_price' => fake()->numberBetween(5, 100) * 1000,
            'image_path' => null,
            'stock_tracking_mode' => ProductTrackingMode::NotTracked,
            'is_active' => true,
            'is_available' => true,
        ];
    }

    public function finishedStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_item_id' => StockItem::factory()->product(),
            'stock_tracking_mode' => ProductTrackingMode::FinishedStock,
        ]);
    }

    public function manualMaterials(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_tracking_mode' => ProductTrackingMode::ManualMaterials,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
            'is_available' => false,
        ]);
    }
}
