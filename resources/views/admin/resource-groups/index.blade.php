<x-layouts.app title="Resources">
    <x-page-header title="Resources and links">
        <x-slot:actions>
            <x-form.button type="button" onclick="window.location='{{ route('admin.resource-groups.create') }}'">
                Add Group</x-form.button>
        </x-slot:actions>
    </x-page-header>

    @forelse ($groups as $group)
        <section class="mb-10">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold">
                    {{ $group->name }}
                    @if ($group->is_private)
                        <span class="ml-1 rounded bg-gray-200 px-2 py-0.5 align-middle text-xs font-normal text-gray-700">Private</span>
                    @endif
                </h2>
                <div class="flex items-center gap-4 text-sm">
                    <x-move-buttons
                        :up="route('admin.resource-groups.move', [$group, 'up'])"
                        :down="route('admin.resource-groups.move', [$group, 'down'])"
                        :first="$loop->first"
                        :last="$loop->last"
                    />
                    <a href="{{ route('admin.resource-groups.edit', $group) }}">Edit group</a>
                    <x-confirm-delete
                        :action="route('admin.resource-groups.destroy', $group)"
                        :message="'Delete the group “' . $group->name . '”?'"
                        label="Delete group"
                    />
                </div>
            </div>

            @if ($group->resources->isEmpty())
                <p class="mb-2 text-sm text-gray-500">No resources in this group.</p>
            @else
                <table class="mb-3 w-full table-fixed border border-gray-300 text-sm">
                    <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                        <tr>
                            <th class="w-2/5 border-b border-gray-300 px-3 py-2">Title</th>
                            <th class="border-b border-gray-300 px-3 py-2">Link or file</th>
                            <th class="w-24 border-b border-gray-300 px-3 py-2">Order</th>
                            <th class="w-28 border-b border-gray-300 px-3 py-2">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($group->resources as $resource)
                            <tr @class(['odd:bg-white even:bg-gray-50', 'text-gray-400' => ! $resource->is_active])>
                                <td class="px-3 py-1">
                                    {{ $resource->title }}
                                    @unless ($resource->is_active)
                                        <span class="ml-1 text-xs">(hidden)</span>
                                    @endunless
                                </td>
                                <td
                                    class="max-w-xs truncate px-3 py-1"
                                    title="{{ $resource->isFile() ? $resource->fileName() : $resource->url }}"
                                >
                                    @if ($resource->isFile())
                                        <a href="{{ route('resources.download', $resource) }}">{{ $resource->fileName() }}</a>
                                        <span class="text-xs text-gray-500">file</span>
                                    @else
                                        <a
                                            href="{{ $resource->url }}"
                                            target="_blank"
                                            rel="noopener"
                                        >{{ $resource->url }}</a>
                                    @endif
                                </td>
                                <td class="px-3 py-1">
                                    <x-move-buttons
                                        :up="route('admin.resources.move', [$resource, 'up'])"
                                        :down="route('admin.resources.move', [$resource, 'down'])"
                                        :first="$loop->first"
                                        :last="$loop->last"
                                    />
                                </td>
                                <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.resources.edit', $resource) }}">Edit</a>
                                    <x-confirm-delete
                                        :action="route('admin.resources.destroy', $resource)"
                                        :message="'Delete “' . $resource->title . '”' . ($resource->isFile() ? ' and its file' : '') . '?'"
                                    />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <a href="{{ route('admin.resource-groups.resources.create', $group) }}" class="text-sm"
                >+ Add a resource to this group</a>
        </section>
    @empty
        <p>There are no resource groups yet.</p>
    @endforelse
</x-layouts.app>
