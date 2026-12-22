@props(['rows', 'heading', 'sortable' => false])

<table @if ($sortable) x-data="sortableTable" @endif class="w-full border border-gray-300 text-sm">
    <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
        <tr>
            <x-sortable-th :sortable="$sortable">{{ $heading }}</x-sortable-th>
            <x-sortable-th :sortable="$sortable" class="text-right">Times Played</x-sortable-th>
            <x-sortable-th :sortable="$sortable" class="text-right">Avg. Score</x-sortable-th>
        </tr>
    </thead>
    <tbody @if ($sortable) data-sortable @endif>
        @foreach ($rows as $row)
            <tr class="odd:bg-white even:bg-gray-50">
                <td class="px-3 py-1 font-mono">{{ strtoupper($row->word) }}</td>
                <td class="px-3 py-1 text-right tabular-nums">{{ $row->count }}</td>
                <td class="px-3 py-1 text-right tabular-nums">{{ $row->average_score ?: '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
