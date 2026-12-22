<?php

namespace Database\Factories;

use App\Models\Bingo;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bingo>
 */
class BingoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date'      => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'player_id' => Player::factory(),
            'word'      => fake()->lexify(str_repeat('?', fake()->numberBetween(7, 8))),
            'score'     => fake()->numberBetween(60, 120),
            'is_valid'  => true,
        ];
    }

    public function phoney(): static
    {
        return $this->state(fn (): array => ['is_valid' => false]);
    }
}
