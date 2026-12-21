<x-layouts.app title="Word Lists">
    <x-page-header title="Word Lists" />

    <h2 class="mb-2 text-2xl font-semibold">Common Six-Letter Stems to Bingos</h2>

    <ul class="list-disc space-y-1 pl-6">
        @foreach ($stems as $stem)
            <li><a href="{{ route('word-lists.stem', $stem) }}">{{ strtoupper($stem) }}</a></li>
        @endforeach
    </ul>
</x-layouts.app>
