@php($heading = \App\Support\DisplayDate::format($date))
<x-layouts.app :title="'Games for ' . $heading">
    <x-page-header :title="'Games for ' . $heading">
        <x-slot:actions>
            <x-form.button
                type="button"
                onclick="window.location='{{ route('admin.games.create', ['date' => $date->toDateString()]) }}'"
            >
                Add New Games</x-form.button>
        </x-slot:actions>
    </x-page-header>

    @if ($unmatched->isNotEmpty())
        <h2 class="mb-2 text-xl font-semibold">Unmatched Games</h2>
        <p class="mb-2 text-sm text-gray-600">
            Only one player has entered these. They do not count towards ratings until they are matched: either the
            other player's entry arrives, or you create the match here.
        </p>

        <table class="mb-8 w-full border border-gray-300 text-sm">
            <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                <tr>
                    <th class="border-b border-gray-300 px-3 py-2">Player</th>
                    <th class="border-b border-gray-300 px-3 py-2 text-right">Score</th>
                    <th class="border-b border-gray-300 px-3 py-2">Opponent</th>
                    <th class="border-b border-gray-300 px-3 py-2 text-right">Opp. Score</th>
                    <th class="border-b border-gray-300 px-3 py-2 text-right">Spread</th>
                    <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unmatched as $game)
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="px-3 py-1">{{ $game->player->full_name }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->player_score }}</td>
                        <td class="px-3 py-1">{{ $game->opponent->full_name }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->opponent_score }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->spread }}</td>
                        <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.games.edit', $game) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.games.match', $game) }}" class="inline">
                                @csrf
                                <button type="submit" class="cursor-pointer text-sky-700 hover:underline">
                                    Create Match
                                </button>
                            </form>
                            <x-confirm-delete
                                :action="route('admin.games.destroy', $game)"
                                :message="'Delete this game, ' . $game->player->full_name . ' v ' . $game->opponent->full_name . '?'"
                            />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($matched->isNotEmpty())
        <h2 class="mb-2 text-xl font-semibold">Matched Games</h2>

        <table
            x-data="sortableTable({ column: 4, descending: true })"
            class="mb-8 w-full border border-gray-300 text-sm"
        >
            <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                <tr>
                    <x-sortable-th>Winner</x-sortable-th>
                    <x-sortable-th class="text-right">Score</x-sortable-th>
                    <x-sortable-th>Loser</x-sortable-th>
                    <x-sortable-th class="text-right">Score</x-sortable-th>
                    <x-sortable-th class="text-right" sorted="descending">Spread</x-sortable-th>
                    <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody data-sortable>
                @foreach ($matched as $game)
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="px-3 py-1">{{ $game->player->full_name }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->player_score }}</td>
                        <td class="px-3 py-1">{{ $game->opponent->full_name }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->opponent_score }}</td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $game->spread }}</td>
                        <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.games.edit', $game) }}">Edit</a>
                            <x-confirm-delete
                                :action="route('admin.games.destroy', $game)"
                                :message="'Delete this game, ' . $game->player->full_name . ' v ' . $game->opponent->full_name . '? It is removed for both players.'"
                            />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($bingos->isNotEmpty())
        <h2 class="mb-2 text-xl font-semibold">Bingos</h2>

        <table class="mb-8 w-full border border-gray-300 text-sm">
            <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                <tr>
                    <th class="border-b border-gray-300 px-3 py-2">Player</th>
                    <th class="border-b border-gray-300 px-3 py-2">Word</th>
                    <th class="border-b border-gray-300 px-3 py-2 text-right">Score</th>
                    <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bingos as $bingo)
                    <tr @class(['odd:bg-white even:bg-gray-50' => $bingo->is_valid, 'bg-red-50' => ! $bingo->is_valid])>
                        <td class="px-3 py-1">{{ $bingo->player->full_name }}</td>
                        <td class="px-3 py-1 font-mono">
                            {{ $bingo->word }}
                            @unless ($bingo->is_valid)
                                <span class="font-sans text-xs text-red-700">(phoney)</span>
                            @endunless
                        </td>
                        <td class="px-3 py-1 text-right tabular-nums">{{ $bingo->score ?? '—' }}</td>
                        <td class="px-3 py-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.bingos.edit', $bingo) }}">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="flex flex-wrap items-center gap-4">
        <form method="POST" action="{{ route('admin.games.ratings.update', $date->toDateString()) }}">
            @csrf
            <x-form.button>Recalculate Ratings</x-form.button>
        </form>
        <a href="{{ route('admin.games.ratings', $date->toDateString()) }}">View Ratings</a>
        <a href="{{ route('admin.games.index') }}">Back to Games List</a>
    </div>
    <p class="mt-2 text-xs text-gray-500">
        Recalculating rebuilds the ratings for this night and every night after it.
    </p>
</x-layouts.app>
