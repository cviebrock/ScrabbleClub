<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string shared by the statistics pages: `?year=` (and `?min_games=` on the player table).
 */
class StatisticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'between:'.config('scrabble.first_year').','.config('scrabble.current_year')],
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
