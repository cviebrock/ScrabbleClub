@props(['games', 'markWinners' => true, 'hideDate' => false, 'combined' => false, 'sortedColumn' => null, 'sortedDescending' => false])

@if ($games->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No games to display.</p>
@else
    <table {{ $attributes->merge(['x-data' => $sortedColumn === null ? 'sortableTable' : 'sortableTable('.json_encode(['column' => $sortedColumn, 'descending' => $sortedDescending]).')']) }} class="mb-6 w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
            <tr>
                @foreach (array_merge($hideDate ? [] : ['Date' => ''], ['Player' => '', 'Score' => 'text-right', 'Opponent' => '', 'O. Score' => 'text-right', ($combined ? 'Combined' : 'Spread') => 'text-right']) as $heading => $align)
                    <th class="sortable border-b border-gray-300 px-3 py-2 {{ $align }}"
                        @if ($sortedColumn === $loop->index) aria-sort="{{ $sortedDescending ? 'descending' : 'ascending' }}" @endif
                        @click="sort($el.cellIndex)">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody data-sortable>
            @foreach ($games as $game)
                @php
                    $playerClass = $opponentClass = '';
                    if ($markWinners) {
                        $playerClass = $game->spread > 0 ? 'bg-green-100' : ($game->spread < 0 ? 'bg-red-100' : '');
                        $opponentClass = $game->spread < 0 ? 'bg-green-100' : ($game->spread > 0 ? 'bg-red-100' : '');
                    }
                @endphp
                <tr class="odd:bg-white even:bg-gray-50">
                    @unless ($hideDate)
                        <td class="whitespace-nowrap px-3 py-1" data-sort="{{ $game->date->toDateString() }}">{{ $game->date->format('d-M-Y') }}</td>
                    @endunless
                    <td class="px-3 py-1 {{ $playerClass }}"><a href="{{ route('players.show', $game->player_id) }}" class="text-inherit">{{ $game->player->full_name }}</a></td>
                    <td class="px-3 py-1 text-right tabular-nums {{ $playerClass }}">{{ $game->player_score }}</td>
                    <td class="px-3 py-1 {{ $opponentClass }}"><a href="{{ route('players.show', $game->opponent_id) }}" class="text-inherit">{{ $game->opponent->full_name }}</a></td>
                    <td class="px-3 py-1 text-right tabular-nums {{ $opponentClass }}">{{ $game->opponent_score }}</td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $combined ? $game->player_score + $game->opponent_score : $game->spread }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
