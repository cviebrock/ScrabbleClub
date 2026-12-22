<x-layouts.app :title="'Stem List - ' . $stem . '+?'">
    <x-page-header :title="'Stem List - ' . $stem . '+?'" />

    <p class="mb-4 text-sm text-gray-600">
        Word list: <strong>{{ strtoupper($list->id) }}</strong>
        @if ($lists->count() > 1)
            (also:
            @foreach ($lists->reject(fn ($other) => $other->is($list)) as $other)
                <a href="{{ route('word-lists.stem', [$stem, 'list' => $other->id]) }}">{{ strtoupper($other->id) }}</a>
                @unless ($loop->last) , @endunless
            @endforeach
            )
        @endif
    </p>

    <table class="w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left">
            <tr>
                <th class="w-12 border-b border-gray-300 px-3 py-2">?</th>
                <th class="border-b border-gray-300 px-3 py-2">Alphagram</th>
                <th class="border-b border-gray-300 px-3 py-2">Words</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $letter => $row)
                <tr class="odd:bg-white even:bg-gray-50">
                    <td class="px-3 py-1 align-top">{{ $letter }}</td>
                    <td class="px-3 py-1 align-top font-mono">{{ strtoupper($row['alphagram']) }}</td>
                    <td class="px-3 py-1 align-top font-mono">
                        @forelse ($row['words'] as $word)
                            {{ strtoupper($word) }}
                            @unless ($loop->last)
                                <br />
                            @endunless
                        @empty
                            -
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layouts.app>
