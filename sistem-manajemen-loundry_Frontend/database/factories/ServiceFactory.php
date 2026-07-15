<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'unit' => fake()->randomElement(['kg', 'item']),
            'price' => fake()->randomFloat(2, 5000, 30000),
            'duration_hours' => fake()->randomElement([12, 24, 48]),
        ];
    }
}
