<?php

namespace Database\Factories;

use App\Enums\StockItemType;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'type' => StockItemType::Ingredient,
            'base_unit' => fake()->randomElement(['g', 'ml', 'pcs']),
            'current_stock' => 0,
            'minimum_stock' => 0,
            'average_unit_cost' => null,
            'is_active' => true,
        ];
    }

    public function product(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StockItemType::Product,
        ]);
    }

    public function ingredient(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => StockItemType::Ingredient,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
