<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $preview = $this->faker->randomElement(array_keys(Article::IMAGE_PAIRS));

        return [
            'name' => $this->faker->sentence(5),
            'date' => $this->faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'preview_image' => $preview,
            'full_image' => Article::IMAGE_PAIRS[$preview],
            'short_desc' => $this->faker->sentence(12),
            'description' => $this->faker->paragraphs(3, true),
        ];
    }
}
