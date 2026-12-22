@php
    $names = ['home' => 'Home Page', 'about' => 'About Page', 'privacy' => 'Privacy Policy'];
    $heading = 'Edit ' . ($names[$page->uri] ?? 'Page');
@endphp
<x-layouts.app :title="$heading">
    <div class="mx-auto max-w-3xl">
        <x-page-header :title="$heading" />

        @if ($page->uri === 'home')
            <p class="mb-4 text-sm text-gray-600">
                The title and text shown at the top of the home page, above the Latest News. A “Find out more …” link to
                the About page is added after the text automatically.
            </p>
        @else
            <p class="mb-4 text-sm text-gray-600">
                The title and text of the
                <a href="{{ route($page->uri === 'about' ? 'about' : 'pages.show', $page->uri === 'about' ? [] : $page) }}">{{ $page->uri === 'about' ? '/about' : '/'.$page->uri }}</a>
                page.
            </p>
        @endif

        <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="title" label="Title" :value="$page->title" required />

            <livewire:markdown-editor
                name="body"
                :label="$page->uri === 'home' ? 'Text' : 'Body'"
                :body="old('body', $page->body)"
                :error="$errors->first('body')"
                :is-page="true"
            />

            @if ($page->allowsSidebar())
                <livewire:markdown-editor
                    name="sidebar"
                    label="Sidebar"
                    :body="old('sidebar', $page->sidebar ?? '')"
                    :error="$errors->first('sidebar')"
                    :is-page="true"
                    :narrow="true"
                />
                <p class="-mt-2 text-xs text-gray-500">
                    Optional. Shown in a column to the right of the body. Paste an image as
                    <code>![Description](https://…)</code>, or a Google Maps “Embed a map” <code>&lt;iframe&gt;</code>.
                    Leave it blank for a full-width page.
                </p>
            @endif

            <div class="flex items-center gap-4">
                <x-form.button>Save Page</x-form.button>
                <a href="{{ route('admin.housekeeping') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
