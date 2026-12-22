<?php

namespace App\Http\Requests\Admin;

use App\Models\Resource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A resource is a link (`url`) or an uploaded `file`, not both. When editing a file resource,
 * leaving both blank keeps the current file.
 */
class ResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A link typed without a scheme ("example.com") is treated as https.
     */
    protected function prepareForValidation(): void
    {
        $url = trim((string) $this->input('url'));

        if ($url !== '' && ! str_contains($url, '://')) {
            $url = 'https://' . $url;
        }

        $this->merge(['url' => $url === '' ? null : $url]);
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        $resource = $this->route('resource');
        $keepsFile = $resource instanceof Resource && $resource->isFile();

        return [
            'title'             => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:5000'],
            'resource_group_id' => [Rule::requiredIf($resource instanceof Resource), 'exists:resource_groups,id'],
            'url'               => [
                'nullable', 'string', 'url:http,https', 'max:255', 'prohibits:file',
                Rule::requiredIf(! $keepsFile && ! $this->hasFile('file')),
            ],
            'file' => [
                'nullable', 'file', 'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile && mb_strlen($value->getClientOriginalName()) > 150) {
                        $fail('The file name must be 150 characters or fewer.');
                    }
                },
            ],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required'  => 'Enter a URL or choose a file.',
            'url.prohibits' => 'Enter a URL or choose a file, not both.',
        ];
    }
}
