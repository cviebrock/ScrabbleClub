<x-layouts.app :title="$news->title">
    <div class="grid gap-x-8 gap-y-4 md:grid-cols-4">
        <div class="md:col-span-3">
            <x-page-header :title="$news->title" />

            <div class="markdown">{{ $news->body_html }}</div>
        </div>

        <aside class="order-first space-y-4 self-start text-sm text-gray-500 md:order-none md:text-right">
            <p>
                Published<br />
                {{ \App\Support\DisplayDate::format($news->date) }}<br />
                by {{ $news->author->name }}
            </p>
            @unless ($news->is_active)
                <p class="font-semibold text-red-600">Inactive (only administrators can see this)</p>
            @endunless
            <p><a href="{{ route('news.index') }}">← News archive</a></p>
        </aside>
    </div>
</x-layouts.app>
