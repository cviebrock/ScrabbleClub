@props(['ratings', 'showPlayer' => false, 'showDate' => true])

@if ($ratings->isEmpty())
    <p class="mb-6 text-sm text-gray-500">No ratings.</p>
@else
    <div class="overflow-x-auto">
        <table {{ $attributes->merge(['x-data' => 'sortableTable'])->class('w-full border border-gray-300 text-sm') }}>
            <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
                <tr>
                    @if ($showPlayer)
                        <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Player</th>
                    @endif
                    @if ($showDate)
                        <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Date</th>
                    @endif
                    @foreach (['Initial Rating', 'Games Played', 'Avg. Opp. Rating', 'Expected Wins', 'Wins', 'K', 'Perf. Rating', 'Change', 'Final Rating'] as $heading)
                        <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody data-sortable>
                @foreach ($ratings as $rating)
                    <tr class="odd:bg-white even:bg-gray-50">
                        @if ($showPlayer)
                            <td class="px-3 py-1"><a href="{{ route('players.show', $rating->player_id) }}">{{ $rating->player->full_name }}</a></td>
                        @endif
                        @if ($showDate)
                            <td class="whitespace-nowrap px-3 py-1" data-sort="{{ $rating->date?->toDateString() }}">{{ $rating->date?->format('d-M-Y') }}</td>
                        @endif
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->starting_rating }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->games_played }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->games_played ? round($rating->total_opponents_ratings / $rating->games_played) : '—' }}</td>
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
