<?php

namespace Database\Factories;

use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firstname'      => fake()->firstName(),
            'lastname'       => fake()->lastName(),
            'email'          => fake()->unique()->safeEmail(),
            'initial_rating' => (int) config('scrabble.initial_rating'),
        ];
    }

    public function withoutEmail(): static
    {
        return $this->state(fn (): array => ['email' => null]);
    }
}
