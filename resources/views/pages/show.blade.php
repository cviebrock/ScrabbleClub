<x-layouts.app :title="$page->title">
    <x-page-header :title="$page->title" />

    <div class="markdown">{{ $page->body_html }}</div>
</x-layouts.app>
