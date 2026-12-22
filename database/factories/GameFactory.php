<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * An unmatched game. The spread is set when the model is saved.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date'             => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'player_id'        => Player::factory(),
            'opponent_id'      => Player::factory(),
            'player_score'     => fake()->numberBetween(200, 550),
            'opponent_score'   => fake()->numberBetween(200, 550),
            'matching_game_id' => null,
        ];
    }

    /**
     * Create the game together with its mirror row from the opponent's point of view.
     * Use as `Game::factory()->matched()->create()`; the returned model is the first row.
     */
    public function matched(): static
    {
        return $this->afterCreating(function (Game $game): void {
            $mirror = Game::factory()->create([
                'date'             => $game->date,
                'player_id'        => $game->opponent_id,
                'opponent_id'      => $game->player_id,
                'player_score'     => $game->opponent_score,
                'opponent_score'   => $game->player_score,
                'matching_game_id' => $game->id,
            ]);

            $game->update(['matching_game_id' => $mirror->id]);
        });
    }
}
