<x-layouts.app :title="$news->title">
    <x-page-header :title="$news->title" />

    <p class="mb-6 text-sm text-gray-500">
        Published {{ \App\Support\DisplayDate::format($news->date) }} by {{ $news->author->name }}
        @unless ($news->is_active)
            |
            <span class="font-semibold text-red-600">Inactive (only administrators can see this)</span>
        @endunless
    </p>

    <div class="markdown">{{ $news->body_html }}</div>

    <p class="mt-8"><a href="{{ route('news.index') }}">← News archive</a></p>
</x-layouts.app>
