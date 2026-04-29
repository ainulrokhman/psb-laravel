<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tryout>
 */
class TryoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = ['tryout', 'maqra'];
        return [
            'title' => fake()->sentence(rand(3,5)),
            'description' => fake()->sentence(5,7),
            'price' => rand(1,50) * 1000,
            'category' => $category[rand(0,1)]
            //
        ];
    }
}
