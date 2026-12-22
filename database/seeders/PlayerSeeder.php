<?php

namespace Database\Seeders;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use Illuminate\Database\Seeder;

/**
 * Development data: a dozen players with a few game nights and some bingos.
 */
class PlayerSeeder extends Seeder
{
    public function run(): void
    {
        $players = Player::factory()->count(12)->create();

        foreach (range(1, 6) as $weeksAgo) {
            $date = now()->subWeeks($weeksAgo)->next('Thursday')->toDateString();
            $night = $players->shuffle()->take(8)->values();

            foreach ($night->chunk(2) as $pair) {
                Game::factory()->matched()->create([
                    'date'        => $date,
                    'player_id'   => $pair->first()->id,
                    'opponent_id' => $pair->last()->id,
                ]);
            }

            Bingo::factory()->create(['date' => $date, 'player_id' => $night->random()->id]);
        }
    }
}
