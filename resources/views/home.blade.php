<x-layouts.app>
    @if ($page)
        <x-page-header :title="$page->title" />

        <div class="markdown">{{ $page->body_html }}</div>
    @else
        <x-page-header :title="config('scrabble.club_name')" />
    @endif
</x-layouts.app>
