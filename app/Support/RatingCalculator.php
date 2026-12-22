<?php

namespace App\Support;

/**
 * The club's Elo-style rating maths for one player on one night.
 */
class RatingCalculator
{
    /**
     * The K-factor: how far a single night can move a rating. New players (fewer than 50 complete
     * games) move more, and so do lower-rated players. See
     * http://www.poslarchive.com/math/software/tsh/lib/perl/Ratings/Elo.pm
     */
    public static function kFactor(int $completeGames, int $rating): int
    {
        $thresholds = $completeGames < 50 ? [30, 24, 15] : [20, 16, 10];

        return match (true) {
            $rating < 1800 => $thresholds[0],
            $rating < 2000 => $thresholds[1],
            default        => $thresholds[2],
        };
    }

    /**
     * @param  int  $startingRating  The player's rating going into the night.
     * @param  int  $kFactor  See kFactor().
     * @param  int  $gamesPlayed  Games played on the night (at least 1).
     * @param  float  $gamesWon  Wins, counting a tie as half a win.
     * @param  int  $plusMinus  Wins minus losses (ties count for nothing).
     * @param  int  $totalOpponentsRatings  The sum of the opponents' ratings going into the night.
     * @return array{starting_rating: int, games_played: int, games_won: float, total_opponents_ratings: int, k_factor: int, expected_wins: float, performance_rating: int, ending_rating: int}
     */
    public static function calculate(int $startingRating, int $kFactor, int $gamesPlayed, float $gamesWon, int $plusMinus, int $totalOpponentsRatings): array
    {
        $averageOpponent = $totalOpponentsRatings / $gamesPlayed;
        $expectedWins = $gamesPlayed / (1 + 10 ** (($averageOpponent - $startingRating) / 400));

        return [
            'starting_rating'         => $startingRating,
            'games_played'            => $gamesPlayed,
            'games_won'               => $gamesWon,
            'total_opponents_ratings' => $totalOpponentsRatings,
            'k_factor'                => $kFactor,
            'expected_wins'           => $expectedWins,
            'performance_rating'      => (int) round($averageOpponent + 400 * $plusMinus / $gamesPlayed),
            'ending_rating'           => (int) round($startingRating + $kFactor * ($gamesWon - $expectedWins)),
        ];
    }
}
