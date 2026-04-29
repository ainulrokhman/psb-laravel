<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QnA>
 */
class QnAFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = ['keuangan', 'mcu'];
        return [
            'question' => fake()->sentence(rand(3, 5)),
            'answer' => fake()->sentence(5, 7),
            'category' => $category[rand(0, 1)],
            //
        ];
    }
}
