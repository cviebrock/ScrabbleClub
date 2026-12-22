<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WordListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['list' => strtolower(trim((string) $this->input('list')))]);
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'list'           => ['required', 'string', 'regex:/^[a-z][a-z0-9]{1,19}$/'],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'file'           => ['required', 'file', 'extensions:txt', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'list.regex'      => 'The word list name must start with a letter and use only lower-case letters and numbers, up to 20 characters (for example wow28).',
            'file.extensions' => 'The word list must be a .txt file.',
            'file.max'        => 'The word list file may not be larger than 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['list' => 'word list name', 'effective_date' => 'effective date', 'file' => 'word list file'];
    }
}
