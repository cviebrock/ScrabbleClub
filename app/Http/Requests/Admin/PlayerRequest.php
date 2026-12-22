<?php

namespace App\Http\Requests\Admin;

use App\Models\Player;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlayerRequest extends FormRequest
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
        $player = $this->route('player');

        return [
            'firstname'      => ['required', 'string', 'max:255'],
            'lastname'       => ['required', 'string', 'max:255'],
            'initial_rating' => ['required', 'integer', 'min:0', 'max:3000'],
            'email'          => ['nullable', 'email', 'max:255', Rule::unique(Player::class)->ignore($player instanceof Player ? $player : null)],
        ];
    }
}
