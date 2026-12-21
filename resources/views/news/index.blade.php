<x-layouts.app title="News Archive">
    <x-page-header title="News Archive" />

    @forelse ($news as $item)
        <div class="border-b border-gray-200 py-6 first:pt-0">
            <x-news.summary :news="$item" />
        </div>
    @empty
        <p>There are no news items to display.</p>
    @endforelse

    <div class="mt-6">{{ $news->links() }}</div>
</x-layouts.app>
