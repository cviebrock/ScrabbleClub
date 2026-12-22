<?php

namespace Database\Factories;

use App\Models\Player;
use App\Models\Rating;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $starting = fake()->numberBetween(800, 1600);
        $ending = $starting + fake()->numberBetween(-40, 40);
        $played = fake()->numberBetween(3, 5);

        return [
            'player_id'               => Player::factory(),
            'date'                    => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'starting_rating'         => $starting,
            'games_played'            => $played,
            'games_won'               => fake()->numberBetween(0, $played * 2) / 2,
            'total_opponents_ratings' => $played * 1200,
            'k_factor'                => 30,
            'expected_wins'           => $played / 2,
            'performance_rating'      => $ending,
            'ending_rating'           => $ending,
        ];
    }
}
