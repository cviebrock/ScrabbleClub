<?php

namespace App\Actions;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\WordList;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Saves what one player reported for one night: their games, and the bingos they played.
 */
class RecordGames
{
    public function __construct(private readonly MatchGame $matchGame) {}

    /**
     * @param  list<array{opponent_id: int, player_score: int, opponent_score: int}>  $games
     * @param  list<array{word: string, score: int|null}>  $bingos
     * @return array{games: int, matched: int, bingos: int, phonies: int}
     */
    public function handle(Player $player, CarbonInterface $date, array $games, array $bingos): array
    {
        $list = $bingos === [] ? null : WordList::effectiveOn($date);

        return DB::transaction(function () use ($player, $date, $games, $bingos, $list): array {
            $matched = 0;
            $phonies = 0;

            foreach ($games as $row) {
                $game = Game::create([...$row, 'player_id' => $player->id, 'date' => $date]);

                if ($this->matchGame->handle($game)) {
                    $matched++;
                }
            }

            foreach ($bingos as $row) {
                $bingo = new Bingo([...$row, 'player_id' => $player->id, 'date' => $date]);
                $bingo->is_valid = $bingo->determineValidity($list);
                $bingo->save();

                $phonies += $bingo->is_valid ? 0 : 1;
            }

            return ['games' => count($games), 'matched' => $matched, 'bingos' => count($bingos), 'phonies' => $phonies];
        });
    }
}
