<?php

use App\Models\News;
use App\Models\Page;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * A Markdown textarea that is submitted with the surrounding form and previews what it will
 * look like. Usage: `<livewire:markdown-editor name="body" label="Body" :body="$text" />`
 * (add `:is-page="true"` for site pages, and `:narrow="true"` to preview at sidebar width).
 */
new class extends Component
{
    public string $name = 'body';

    public string $label = 'Body';

    public string $body = '';

    public string $error = '';

    /** Pages (written by administrators) allow raw HTML; news does not. */
    public bool $isPage = false;

    /** Preview at the width of a page sidebar, so it looks as it will on the public page. */
    public bool $narrow = false;

    #[Computed]
    public function preview(): HtmlString
    {
        return $this->isPage ? (new Page(['body' => $this->body]))->body_html : (new News(['body' => $this->body]))->body_html;
    }
};
?>

<div class="space-y-1">
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>

    <textarea
        name="{{ $name }}"
        id="{{ $name }}"
        rows="12"
        wire:model.live.debounce.400ms="body"
        @class([
            'block w-full rounded border px-3 py-2 font-mono text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
            'border-gray-300' => $error === '',
            'border-red-500'  => $error !== '',
        ])
    ></textarea>

    <p class="text-xs text-gray-500">
        Written in <a href="https://commonmark.org/help/" target="_blank" rel="noopener">Markdown</a>. The preview
        updates as you type.
    </p>

    @if ($error !== '')
        <p class="text-sm text-red-600">{{ $error }}</p>
    @endif

    <h2 class="block pt-3 text-sm font-medium text-gray-700">Preview</h2>

    <div class="rounded border border-gray-200 bg-gray-50 p-4">
        @if (trim($body) === '')
            <p class="text-sm text-gray-400">Nothing to preview yet.</p>
        @else
            <div @class(['markdown', 'sidebar max-w-[24.5rem]' => $narrow])>{{ $this->preview }}</div>
        @endif
    </div>
</div>
