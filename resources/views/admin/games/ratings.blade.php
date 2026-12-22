<x-layouts.app :title="'Ratings for ' . \App\Support\DisplayDate::format($date)">
    <x-page-header :title="'Ratings for ' . \App\Support\DisplayDate::format($date)">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.games.ratings.update', $date->toDateString()) }}">
                @csrf
                <x-form.button>Recalculate Ratings</x-form.button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($unmatchedGames > 0)
        <p class="mb-4 rounded border border-yellow-300 bg-yellow-50 px-3 py-2 text-sm text-yellow-900">
            {{ $unmatchedGames }} unmatched {{ \Illuminate\Support\Str::plural('game', $unmatchedGames) }} on this night {{ $unmatchedGames === 1 ? 'is' : 'are' }} not
            counted. <a href="{{ route('admin.games.night', $date->toDateString()) }}">Review them</a>.
        </p>
    @endif

    @if ($ratings->isEmpty())
        <p class="mb-6 text-gray-600">
            There are no ratings for this night yet. Use “Recalculate Ratings” to create them.
        </p>
    @else
        <table
            x-data="sortableTable({ column: 8, descending: true })"
            class="mb-6 w-full border border-gray-300 text-sm"
        >
            <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                <tr>
                    <x-sortable-th>Player</x-sortable-th>
                    <x-sortable-th class="text-right">Initial Rating</x-sortable-th>
                    <x-sortable-th class="text-right">Games Played</x-sortable-th>
                    <x-sortable-th class="text-right">Avg. Opp. Rating</x-sortable-th>
                    <x-sortable-th class="text-right">Expected Wins</x-sortable-th>
                    <x-sortable-th class="text-right">Wins</x-sortable-th>
                    <x-sortable-th class="text-right">K</x-sortable-th>
                    <x-sortable-th class="text-right">Perf. Rating</x-sortable-th>
                    <x-sortable-th class="text-right" sorted="descending">Change</x-sortable-th>
                    <x-sortable-th class="text-right">Final Rating</x-sortable-th>
                </tr>
            </thead>
            <tbody data-sortable>
                @foreach ($ratings as $rating)
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="px-3 py-1 whitespace-nowrap">{{ $rating->player->full_name }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->starting_rating }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->games_played }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">
                            {{ $rating->games_played > 0 ? round($rating->total_opponents_ratings / $rating->games_played) : '—' }}
                        </td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->expected_wins }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">
                            {{ rtrim(rtrim($rating->games_won, '0'), '.') }}
                        </td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->k_factor }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->performance_rating }}</td>
                        <td class="px-3 py-1 text-right tabular-nums" data-sort="{{ $rating->delta }}">
                            {{ sprintf('%+d', $rating->delta) }}
                        </td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $rating->ending_rating }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="flex items-center gap-4">
        <a href="{{ route('admin.games.night', $date->toDateString()) }}">Back to This Night's Games</a>
        <a href="{{ route('admin.games.index') }}">Back to Games List</a>
    </div>
</x-layouts.app>
