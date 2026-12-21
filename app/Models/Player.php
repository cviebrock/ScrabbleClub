<?php

namespace App\Models;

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
#[Fillable(['firstname', 'lastname', 'email'])]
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
     * The player's rating after their most recent rated night, or the initial rating.
     */
    public function currentRating(): int
    {
        return $this->ratingBefore(null);
    }

    /**
     * The player's rating going into the given date (strictly before it), or the initial
     * rating if they have never been rated. With no date, the latest rating is used.
     */
    public function ratingBefore(?CarbonInterface $date): int
    {
        $rating = $this->ratings()
            ->whereNotNull('ending_rating')
            ->when($date, fn (Builder $query) => $query->where('date', '<', $date->toDateString()))
            ->reorder('date', 'desc')
            ->value('ending_rating');

        return (int) ($rating ?? config('scrabble.initial_rating'));
    }
}
