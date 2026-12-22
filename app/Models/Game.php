<?php

namespace App\Models;

use App\Models\Concerns\FiltersByYear;
use Carbon\CarbonInterface;
use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Each game is stored twice, once from each player's point of view, and the two rows
 * point at each other through `matching_game_id`.
 *
 * @property CarbonInterface $date
 */
#[Fillable(['date', 'player_id', 'opponent_id', 'player_score', 'opponent_score', 'matching_game_id'])]
class Game extends Model
{
    use FiltersByYear;

    /** @use HasFactory<GameFactory> */
    use HasFactory;

    /** The highest score one player can have in a game. */
    public const MAXIMUM_SCORE = 1200;

    protected static function booted(): void
    {
        static::saving(function (Game $game): void {
            $game->spread = $game->player_score - $game->opponent_score;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date'           => 'date',
            'player_score'   => 'integer',
            'opponent_score' => 'integer',
            'spread'         => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function opponent(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'opponent_id');
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function matchingGame(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'matching_game_id');
    }

    /**
     * Delete the game and, if it has been matched, the other player's row of it too, so no game is
     * left half-recorded.
     */
    public function deleteWithMatch(): void
    {
        DB::transaction(function (): void {
            $match = $this->matching_game_id === null ? null : Game::query()->find($this->matching_game_id);

            $match?->update(['matching_game_id' => null]);
            $this->update(['matching_game_id' => null]);

            $match?->delete();
            $this->delete();
        });
    }

    /**
     * Add the win, tie and loss counts and the average scores of the games in the query, from each row's
     * player's point of view. This is the one definition of that tally; group the query to get one per player.
     * Use it on a base query (`->toBase()`), since the result is not a game.
     *
     * @param  Builder<Game>  $query
     */
    #[Scope]
    protected function withRecordTotals(Builder $query): void
    {
        $query->selectRaw('
            count(*) as games_played,
            count(*) filter (where spread > 0) as wins,
            count(*) filter (where spread = 0) as ties,
            count(*) filter (where spread < 0) as losses,
            round(avg(player_score)) as average_score,
            round(avg(opponent_score)) as average_opponent_score,
            round(avg(spread)) as average_spread
        ');
    }

    /**
     * Games that have both rows entered (the opponent's perspective exists).
     *
     * @param  Builder<Game>  $query
     */
    #[Scope]
    protected function complete(Builder $query): void
    {
        $query->whereNotNull('matching_game_id');
    }

    /**
     * Games still waiting for the other player's row to be entered.
     *
     * @param  Builder<Game>  $query
     */
    #[Scope]
    protected function incomplete(Builder $query): void
    {
        $query->whereNull('matching_game_id');
    }

    /**
     * Whether both players' rows of the game have been entered. The instance form of the `complete()` scope.
     */
    public function isComplete(): bool
    {
        return $this->matching_game_id !== null;
    }
}
