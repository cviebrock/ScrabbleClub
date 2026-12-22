<?php

namespace App\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one definition of "a player's latest rating": the `ending_rating` of their most recent rated night,
 * where the latest night wins and a tie on the date goes to the row inserted last. Rows without a date or
 * an ending rating are not rated nights and are ignored. Players who have never been rated are absent from
 * the results, so callers decide on their own fallback (usually the player's initial rating).
 */
class LatestRatings
{
    /**
     * Ratings going into the date, from nights strictly before it. With no date, the latest ratings there are.
     *
     * @return Collection<int, int> Ratings keyed by player id.
     */
    public static function before(?string $date = null, ?int $playerId = null): Collection
    {
        return self::query('<', $date, $playerId);
    }

    /**
     * Ratings as of the end of the date, from nights on or before it.
     *
     * @return Collection<int, int> Ratings keyed by player id.
     */
    public static function onOrBefore(string $date, ?int $playerId = null): Collection
    {
        return self::query('<=', $date, $playerId);
    }

    /**
     * @return Collection<int, int>
     */
    private static function query(string $operator, ?string $date, ?int $playerId): Collection
    {
        /** @var Collection<int, int> $ratings */
        $ratings = DB::table('ratings')
            ->selectRaw('distinct on (player_id) player_id, ending_rating')
            ->whereNotNull('ending_rating')
            ->whereNotNull('date')
            ->when($date, fn ($query, string $date) => $query->where('date', $operator, $date))
            ->when($playerId, fn ($query, int $playerId) => $query->where('player_id', $playerId))
            ->orderBy('player_id')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->pluck('ending_rating', 'player_id')
            ->map(fn (mixed $rating): int => (int) $rating);

        return $ratings;
    }
}
