<?php

namespace Database\Factories;

use App\Models\WordList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WordList>
 */
class WordListFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id'             => fake()->unique()->lexify('list-????'),
            'effective_date' => fake()->date(),
        ];
    }

    public function undated(): static
    {
        return $this->state(fn (): array => ['effective_date' => null]);
    }

    public function effective(string $date): static
    {
        return $this->state(fn (): array => ['effective_date' => $date]);
    }
}
