<x-layouts.app title="Resources & Links">
    <x-page-header title="Resources & Links" />

    @forelse ($groups as $group)
        <section class="mb-8">
            <h2 class="mb-2 text-2xl font-semibold">
                {{ $group->name }}
                @if ($group->is_private)
                    <span class="ml-2 rounded bg-gray-200 px-2 py-0.5 text-xs font-normal text-gray-600">Private</span>
                @endif
            </h2>

            <ul class="list-disc space-y-3 pl-6">
                @foreach ($group->resources as $resource)
                    <li>
                        @if ($resource->isFile())
                            <a href="{{ route('resources.download', $resource) }}">{{ $resource->title }}</a>
                        @else
                            <a href="{{ $resource->url }}" target="_blank" rel="noopener">{{ $resource->title }}</a>
                        @endif
                        @if ($resource->description)
                            <div class="text-sm text-gray-600">{{ $resource->description }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p>There are no resources to display.</p>
    @endforelse
</x-layouts.app>
