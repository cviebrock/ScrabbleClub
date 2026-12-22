@props(['games', 'markWinners' => true, 'hideDate' => false, 'combined' => false, 'sortable' => true, 'sortedColumn' => null, 'sortedDescending' => false])

@if ($games->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No games to display.</p>
@else
    @php
        $initial = $sortedColumn === null ? '' : '(' . json_encode(['column' => $sortedColumn, 'descending' => $sortedDescending]) . ')';
        $headings = array_merge($hideDate ? [] : ['Date' => ''], ['Player' => '', 'Score' => 'text-right', 'Opponent' => '', 'O. Score' => 'text-right', ($combined ? 'Combined' : 'Spread') => 'text-right']);
    @endphp

    <table
        {{ $attributes->merge(['x-data' => $sortable ? 'sortableTable'.$initial : null]) }}
        class="mb-6 w-full border border-gray-300 text-sm"
    >
        <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
            <tr>
                @foreach ($headings as $heading => $align)
                    <x-sortable-th
                        :sortable="$sortable"
                        :sorted="$sortedColumn === $loop->index ? ($sortedDescending ? 'descending' : 'ascending') : null"
                        :class="$align"
                    >{{ $heading }}</x-sortable-th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-300/30" @if ($sortable) data-sortable @endif>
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
                        <td class="px-3 py-2 whitespace-nowrap" data-sort="{{ $game->date->toDateString() }}">
                            {{ \App\Support\DisplayDate::format($game->date) }}
                        </td>
                    @endunless
                    <td class="px-3 py-2 {{ $playerClass }}">
                        <a
                            href="{{ route('players.show', $game->player_id) }}"
                            class="text-inherit"
                        >{{ $game->player->full_name }}</a>
                    </td>
                    <td class="px-3 py-2 text-right tabular-nums {{ $playerClass }}">{{ $game->player_score }}</td>
                    <td class="px-3 py-2 {{ $opponentClass }}">
                        <a
                            href="{{ route('players.show', $game->opponent_id) }}"
                            class="text-inherit"
                        >{{ $game->opponent->full_name }}</a>
                    </td>
                    <td class="px-3 py-2 text-right tabular-nums {{ $opponentClass }}">{{ $game->opponent_score }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">
                        {{ $combined ? $game->player_score + $game->opponent_score : $game->spread }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
