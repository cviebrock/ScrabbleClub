<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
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
            'title'   => ['required', 'string', 'max:255'],
            'body'    => ['required', 'string', 'max:65000'],
            'sidebar' => [
                Rule::prohibitedIf(fn (): bool => ! $this->route('page')->allowsSidebar()),
                'nullable', 'string', 'max:65000',
            ],
        ];
    }
}
