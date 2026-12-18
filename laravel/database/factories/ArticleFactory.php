<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $images = $this->faker->randomElement([
            ['preview.jpg', 'full.jpeg'],
            ['preview_2.jpg', 'full_2.jpeg'],
        ]);

        return [
            'name' => $this->faker->sentence(5),
            'date' => $this->faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'preview_image' => $images[0],
            'full_image' => $images[1],
            'short_desc' => $this->faker->sentence(12),
            'description' => $this->faker->paragraphs(3, true),
        ];
    }
}
