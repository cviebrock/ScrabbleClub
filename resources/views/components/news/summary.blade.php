@props(['news', 'heading' => 'h2'])

<article class="space-y-2">
    <{{ $heading }} class="text-xl font-semibold">
        <a href="{{ route('news.show', [$news, $news->slug]) }}" class="text-gray-900 no-underline hover:underline">{{ $news->title }}</a>
    </{{ $heading }}>

    <p class="text-sm text-gray-500">
        {{ $news->date->format('d-M-Y') }} | {{ $news->author->name }}
        @unless ($news->is_active)
            | <span class="font-semibold text-red-600">Inactive</span>
        @endunless
    </p>

    <div class="markdown">{{ $news->summary_html }}</div>

    @if ($news->hasMoreThanSummary())
        <p><a href="{{ route('news.show', [$news, $news->slug]) }}">Read more…</a></p>
    @endif
</article>
