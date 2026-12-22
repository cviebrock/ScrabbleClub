<x-layouts.app title="News">
    <x-page-header title="News">
        <x-slot:actions>
            <x-form.button type="button" onclick="window.location='{{ route('admin.news.create') }}'">
                Add News Item</x-form.button>
        </x-slot:actions>
    </x-page-header>

    <table class="mb-6 w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
            <tr>
                <th class="border-b border-gray-300 px-3 py-2">Date</th>
                <th class="border-b border-gray-300 px-3 py-2">Title</th>
                <th class="border-b border-gray-300 px-3 py-2">Author</th>
                <th class="border-b border-gray-300 px-3 py-2">Published</th>
                <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($news as $item)
                <tr class="odd:bg-white even:bg-gray-50">
                    <td class="px-3 py-1 whitespace-nowrap">{{ \App\Support\DisplayDate::format($item->date) }}</td>
                    <td class="px-3 py-1">
                        <a href="{{ route('news.show', [$item, $item->slug]) }}">{{ $item->title }}</a>
                    </td>
                    <td class="px-3 py-1 whitespace-nowrap">{{ $item->author->name }}</td>
                    <td class="px-3 py-1">{{ $item->is_active ? 'Yes' : 'No' }}</td>
                    <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.news.edit', $item) }}">Edit</a>
                        <x-confirm-delete
                            :action="route('admin.news.destroy', $item)"
                            :message="'Delete “' . $item->title . '”?'"
                        />
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $news->links() }}
</x-layouts.app>
