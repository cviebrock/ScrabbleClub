<?php

namespace Database\Factories;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date'      => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'title'     => rtrim(fake()->sentence(5), '.'),
            'body'      => implode("\n\n", fake()->paragraphs(3)),
            'author_id' => User::factory(),
            'is_active' => true,
            'fb_album'  => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
