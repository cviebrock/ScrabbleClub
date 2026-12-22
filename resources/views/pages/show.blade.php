<x-layouts.app :title="$page->title">
    <x-page-header :title="$page->title" />

    @if ($page->sidebar_html)
        <div class="grid gap-8 md:grid-cols-12">
            <div class="markdown md:col-span-7">{{ $page->body_html }}</div>
            <aside class="markdown sidebar md:col-span-5">{{ $page->sidebar_html }}</aside>
        </div>
    @else
        <div class="markdown">{{ $page->body_html }}</div>
    @endif
</x-layouts.app>
