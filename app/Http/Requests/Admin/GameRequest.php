<?php

namespace App\Http\Requests\Admin;

use App\Models\Game;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'date'           => ['required', 'date_format:Y-m-d'],
            'player_id'      => ['required', 'integer', 'exists:players,id'],
            'opponent_id'    => ['required', 'integer', 'exists:players,id', 'different:player_id'],
            'player_score'   => ['required', 'integer', 'min:0', 'max:' . Game::MAXIMUM_SCORE],
            'opponent_score' => ['required', 'integer', 'min:0', 'max:' . Game::MAXIMUM_SCORE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['opponent_id.different' => 'A player cannot play themselves.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['player_id' => 'player', 'opponent_id' => 'opponent'];
    }
}
