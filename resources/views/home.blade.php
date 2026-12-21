<x-layouts.app>
    @if ($page)
        <x-page-header :title="$page->title" />

        <div class="markdown">{{ $page->body_html }}</div>
    @else
        <x-page-header :title="config('scrabble.club_name')" />
    @endif

    @if ($news->isNotEmpty())
        <h2 class="mb-4 mt-10 border-b border-gray-300 pb-1 text-2xl font-semibold">Latest News</h2>

        <div class="space-y-8">
            @foreach ($news as $item)
                <x-news.summary :news="$item" heading="h3" />
            @endforeach
        </div>

        <p class="mt-6"><a href="{{ route('news.index') }}">News archive →</a></p>
    @endif
</x-layouts.app>
