@props(['rows', 'heading'])

<table x-data="sortableTable" class="w-full border border-gray-300 text-sm">
    <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
        <tr>
            <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">{{ $heading }}</th>
            <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Times Played</th>
            <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Avg. Score</th>
        </tr>
    </thead>
    <tbody data-sortable>
        @foreach ($rows as $row)
            <tr class="odd:bg-white even:bg-gray-50">
                <td class="px-3 py-1 font-mono">{{ strtoupper($row->word) }}</td>
                <td class="px-3 py-1 text-right tabular-nums">{{ $row->count }}</td>
                <td class="px-3 py-1 text-right tabular-nums">{{ $row->average_score ?: '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
