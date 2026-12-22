<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The year (`?year=`, or in the path on the club page) shared by the statistics pages, and
 * `?min_games=` on the player table.
 */
class StatisticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pages that take the year in the path (`/club/2026`) validate it like the query string value.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('year') !== null) {
            $this->merge(['year' => $this->route('year')]);
        }
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'year'      => ['nullable', 'integer', 'between:' . config('scrabble.first_year') . ',' . config('scrabble.current_year')],
            'min_games' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * The selected year, or the fallback (null meaning "all time") when none is given.
     */
    public function year(?int $default = null): ?int
    {
        return $this->filled('year') ? $this->integer('year') : $default;
    }

    public function minimumGames(): ?int
    {
        return $this->filled('min_games') ? $this->integer('min_games') : null;
    }
}
