<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Player;
use App\Models\Rating;
use App\Queries\PlayerProfile;
use App\Queries\PlayerStatistics;
use Illuminate\Contracts\View\View;

class PlayerController extends Controller
{
    /**
     * Players ranked by the year's results. Players below the minimum number of games are listed
     * after the others and do not get ranking badges.
     */
    public function index(StatisticsRequest $request, PlayerStatistics $statistics): View
    {
        $year = $request->year(config('scrabble.current_year'));

        $players = $statistics->forYear($year);
        $minimumGames = $request->minimumGames()
            ?? ($players->isEmpty() ? 0 : (int) floor($statistics->totalGames($year) / $players->count()));

        [$qualified, $others] = $players->partition(fn (object $player): bool => $player->games_played >= $minimumGames);

        $rankings = [
            'rating'         => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $p->rating ?? 0]),
            'win_percentage' => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $this->winPercentage($p)]),
            'average_score'  => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $p->average_score]),
            'best_score'     => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $p->best_score]),
            'bingos'         => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $p->games_played ? $p->bingos / $p->games_played : 0]),
            'phoniness'      => $qualified->mapWithKeys(fn (object $p): array => [$p->id => $p->phoniness ?? 0]),
        ];

        $badges = collect($rankings)->map(fn ($values) => $values->sortDesc()->take(5)->keys()->flip()->map(fn (int $position): int => $position + 1));

        return view('players.index', [
            'year'         => $year,
            'lastGame'     => $statistics->lastGameDate($year),
            'minimumGames' => $minimumGames,
            'qualified'    => $qualified->sortByDesc(fn (object $p): array => [$this->winPercentage($p), $p->games_played])->values(),
            'others'       => $others->values(),
            'badges'       => $badges,
        ]);
    }

    public function show(Player $player, StatisticsRequest $request): View
    {
        $profile = new PlayerProfile($player, $request->year());
        $ratings = $profile->ratings();

        return view('players.show', [
            'player'      => $player,
            'year'        => $request->year(),
            'summary'     => $profile->summary(),
            'bingos'      => $profile->bingos(),
            'highlights'  => $profile->highlights(),
            'ratings'     => $ratings,
            'ratingChart' => [
                'points' => $ratings->map(fn ($rating): array => [$rating->date->toDateString(), $rating->ending_rating, $rating->performance_rating])->all(),
                'min'    => $request->year() ? Rating::yearBounds($request->year())[0] : null,
                'max'    => $request->year() ? Rating::yearBounds($request->year())[1] : null,
            ],
            'currentRating' => $player->currentRating(),
            'opponents'     => Player::query()->whereKeyNot($player->id)->alphabetical()->get(['id', 'firstname', 'lastname']),
        ]);
    }

    private function winPercentage(object $player): float
    {
        return $player->games_played === 0 ? 0 : 100 * ($player->wins + $player->ties / 2) / $player->games_played;
    }
}
