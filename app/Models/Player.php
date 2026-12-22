<?php

namespace App\Models;

use App\Queries\LatestRatings;
use App\Support\RatingCalculator;
use Carbon\CarbonInterface;
use Database\Factories\PlayerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read string $full_name
 */
#[Fillable(['firstname', 'lastname', 'email', 'initial_rating'])]
class Player extends Model
{
    /** @use HasFactory<PlayerFactory> */
    use HasFactory;

    /**
     * @return HasMany<Game, $this>
     */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    /**
     * @return HasMany<Bingo, $this>
     */
    public function bingos(): HasMany
    {
        return $this->hasMany(Bingo::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class)->orderBy('date');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->firstname} {$this->lastname}"));
    }

    /**
     * @param  Builder<Player>  $query
     */
    #[Scope]
    protected function alphabetical(Builder $query): void
    {
        $query->orderBy('lastname')->orderBy('firstname');
    }

    /**
     * Every player, in name order, with just the columns needed to list them in a select box or picker.
     *
     * @param  Builder<Player>  $query
     */
    #[Scope]
    protected function forSelect(Builder $query): void
    {
        $query->alphabetical()->select(['id', 'firstname', 'lastname']);
    }

    /**
     * The player's rating after their most recent rated night, or the initial rating.
     */
    public function currentRating(): int
    {
        return $this->ratingBefore(null);
    }

    /**
     * The K-factor for the player's night on the given date: it depends on how many complete
     * games they had played before it and the rating they went into it with.
     */
    public function kFactorOn(CarbonInterface $date): int
    {
        $completeGames = $this->games()->complete()->where('date', '<', $date->toDateString())->count();

        return RatingCalculator::kFactor($completeGames, $this->ratingBefore($date));
    }

    /**
     * The player's rating going into the given date (strictly before it), or the initial
     * rating if they have never been rated. With no date, the latest rating is used.
     */
    public function ratingBefore(?CarbonInterface $date): int
    {
        $rating = LatestRatings::before($date?->toDateString(), $this->id)->get($this->id);

        return (int) ($rating ?? $this->initial_rating);
    }
}
