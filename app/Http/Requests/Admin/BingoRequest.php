<?php

namespace App\Http\Requests\Admin;

use App\Models\Bingo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BingoRequest extends FormRequest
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
            'date'      => ['required', 'date'],
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'word'      => ['required', 'string', 'regex:/^[A-Za-z]+$/', 'min:2', 'max:15'],
            'score'     => ['nullable', 'integer', 'min:' . Bingo::MINIMUM_SCORE, 'max:' . Bingo::MAXIMUM_SCORE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['word.regex' => 'The word may only contain letters.'];
    }
}
