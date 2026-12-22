@props(['bingos', 'showPlayer' => true, 'showDate' => true, 'sortable' => true])

@if ($bingos->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No bingos.</p>
@else
    <table {{ $attributes->merge(['x-data' => $sortable ? 'sortableTable' : null])->class('w-full border border-gray-300 text-sm') }}>
        <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
            <tr>
                @if ($showDate)
                    <x-sortable-th :sortable="$sortable">Date</x-sortable-th>
                @endif
                @if ($showPlayer)
                    <x-sortable-th :sortable="$sortable">Player</x-sortable-th>
                @endif
                <x-sortable-th :sortable="$sortable">Bingo</x-sortable-th>
                <x-sortable-th :sortable="$sortable" class="text-right">Score</x-sortable-th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100" @if ($sortable) data-sortable @endif>
            @foreach ($bingos as $bingo)
                <tr @class(['bg-red-100' => ! $bingo->is_valid, 'odd:bg-white even:bg-gray-50' => $bingo->is_valid])>
                    @if ($showDate)
                        <td class="px-3 py-2 whitespace-nowrap" data-sort="{{ $bingo->date->toDateString() }}">
                            {{ \App\Support\DisplayDate::format($bingo->date) }}
                        </td>
                    @endif
                    @if ($showPlayer)
                        <td class="px-3 py-2">
                            <a
                                href="{{ route('players.show', $bingo->player_id) }}"
                                class="text-inherit"
                            >{{ $bingo->player->full_name }}</a>
                        </td>
                    @endif
                    <td class="px-3 py-2 font-mono"><x-bingo-mark :valid="$bingo->is_valid" />{{ $bingo->word }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ $bingo->score ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
