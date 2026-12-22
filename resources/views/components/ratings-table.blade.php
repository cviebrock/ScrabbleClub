@props(['ratings', 'showPlayer' => false, 'showDate' => true, 'sortedColumn' => null, 'sortedDescending' => false])

@if ($ratings->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No ratings.</p>
@else
    <div class="overflow-x-auto">
        <table {{ $attributes->merge(['x-data' => 'sortableTable'.($sortedColumn === null ? '' : '('.json_encode(['column' => $sortedColumn, 'descending' => $sortedDescending]).')')])->class('w-full border border-gray-300 text-sm') }}>
            <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                <tr>
                    @php
                        $headings = array_merge($showPlayer ? ['Player' => ''] : [], $showDate ? ['Date' => ''] : [], array_fill_keys(['Initial Rating', 'Games Played', 'Avg. Opp. Rating', 'Expected Wins', 'Wins', 'K', 'Perf. Rating', 'Change', 'Final Rating'], 'text-right'));
                    @endphp
                    @foreach ($headings as $heading => $align)
                        <x-sortable-th
                            :sorted="$sortedColumn === $loop->index ? ($sortedDescending ? 'descending' : 'ascending') : null"
                            :class="$align . ($heading === 'Player' ? ' whitespace-nowrap' : '')"
                        >{{ $heading }}</x-sortable-th>
                    @endforeach
                </tr>
            </thead>
            <tbody data-sortable>
                @foreach ($ratings as $rating)
                    <tr class="odd:bg-white even:bg-gray-50">
                        @if ($showPlayer)
                            <td class="px-3 py-1 whitespace-nowrap">
                                <a href="{{ route('players.show', $rating->player_id) }}">{{ $rating->player->full_name }}</a>
                            </td>
                        @endif
                        @if ($showDate)
                            <td class="px-3 py-1 whitespace-nowrap" data-sort="{{ $rating->date?->toDateString() }}">
                                {{ \App\Support\DisplayDate::format($rating->date) }}
                            </td>
                        @endif
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->starting_rating }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->games_played }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">
                            {{ $rating->games_played ? round($rating->total_opponents_ratings / $rating->games_played) : '—' }}
                        </td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->expected_wins }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->games_won }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->k_factor }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->performance_rating }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ sprintf('%+d', $rating->delta) }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->ending_rating }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
