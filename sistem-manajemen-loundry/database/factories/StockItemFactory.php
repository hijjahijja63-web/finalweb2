<?php

namespace Database\Factories;

use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'unit' => fake()->randomElement(['pcs', 'liter', 'kg']),
            'stock' => fake()->randomFloat(2, 10, 100),
            'min_stock' => fake()->randomFloat(2, 5, 20),
        ];
    }
}
