@props(['bingos', 'showPlayer' => true, 'showDate' => true])

@if ($bingos->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No bingos.</p>
@else
    <table {{ $attributes->merge(['x-data' => 'sortableTable'])->class('w-full border border-gray-300 text-sm') }}>
        <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
            <tr>
                @if ($showDate)
                    <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Date</th>
                @endif
                @if ($showPlayer)
                    <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Player</th>
                @endif
                <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Bingo</th>
                <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Score</th>
            </tr>
        </thead>
        <tbody data-sortable>
            @foreach ($bingos as $bingo)
                <tr @class(['odd:bg-white even:bg-gray-50', 'text-red-700' => ! $bingo->is_valid])>
                    @if ($showDate)
                        <td class="whitespace-nowrap px-3 py-1" data-sort="{{ $bingo->date->toDateString() }}">{{ $bingo->date->format('d-M-Y') }}</td>
                    @endif
                    @if ($showPlayer)
                        <td class="px-3 py-1"><a href="{{ route('players.show', $bingo->player_id) }}" class="text-inherit">{{ $bingo->player->full_name }}</a></td>
                    @endif
                    <td class="px-3 py-1 font-mono">
                        <span class="mr-1 {{ $bingo->is_valid ? 'text-green-700' : 'text-red-700' }}" title="{{ $bingo->is_valid ? 'Valid' : 'Phoney' }}">{{ $bingo->is_valid ? '✓' : '✗' }}</span>{{ $bingo->word }}
                    </td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $bingo->score ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
