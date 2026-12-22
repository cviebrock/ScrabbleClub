@props(['games', 'markWinners' => true, 'hideDate' => false, 'combined' => false])

@if ($games->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No games to display.</p>
@else
    <table {{ $attributes->merge(['x-data' => 'sortableTable']) }} class="mb-6 w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
            <tr>
                @unless ($hideDate)
                    <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Date</th>
                @endunless
                <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Player</th>
                <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Score</th>
                <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Opponent</th>
                <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">O. Score</th>
                <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">{{ $combined ? 'Combined' : 'Spread' }}</th>
            </tr>
        </thead>
        <tbody data-sortable>
            @foreach ($games as $game)
                @php
                    $playerClass = $opponentClass = '';
                    if ($markWinners) {
                        $playerClass = $game->spread > 0 ? 'font-semibold text-green-800' : ($game->spread < 0 ? 'text-red-800' : 'text-gray-600');
                        $opponentClass = $game->spread < 0 ? 'font-semibold text-green-800' : ($game->spread > 0 ? 'text-red-800' : 'text-gray-600');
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
