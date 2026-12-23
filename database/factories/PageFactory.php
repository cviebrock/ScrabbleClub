<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uri'   => fake()->unique()->slug(2),
            'title' => rtrim(fake()->sentence(3), '.'),
            'body'  => fake()->paragraphs(2, true),
        ];
    }

    public function home(): static
    {
        return $this->state(fn (): array => ['uri' => 'home']);
    }
}
