<x-layouts.app title="Players">
    <x-year-picker :year="$year" :all="false" />

    <x-page-header title="Player Statistics" />

    <p class="-mt-4 mb-6 text-sm text-gray-500">
        For {{ $year }}
        @if ($lastGame)
            / As of {{ \Illuminate\Support\Carbon::parse($lastGame)->format('d-M-Y') }}
        @endif
        @if ($minimumGames)
            / Minimum {{ $minimumGames }} {{ Str::plural('game', $minimumGames) }} played
        @endif
    </p>

    @if ($qualified->isEmpty() && $others->isEmpty())
        <p>There are no statistics available for this time period.</p>
    @else
        <div class="overflow-x-auto">
            <table
                x-data="sortableTable({ column: 4, descending: true })"
                class="w-full border border-gray-300 text-[13px]"
            >
                <thead class="bg-gray-100 text-left text-[11px] text-gray-600 uppercase">
                    <tr>
                        @foreach (['Name' => '', 'Club Rating' => 'text-right', 'Games' => 'text-right', 'Record' => '', 'Win %' => 'text-right', 'Avg. Score' => 'text-right', 'Avg. Against' => 'text-right', 'Avg. Spread' => 'text-right', 'High Score' => 'text-right', 'Bingos/ Game' => 'text-right', 'Phoney Bingos' => 'text-right'] as $heading => $align)
                            <th
                                class="sortable border-b border-gray-300 px-1 py-2 {{ $align }}"
                                @if ($heading === 'Win %') aria-sort="descending" @endif
                                @click="sort($el.cellIndex)"
                            >
                                {{ $heading }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                @foreach ([$qualified, $others] as $group)
                    @continue($group->isEmpty())
                    <tbody
                        @if ($loop->first) data-sortable @else class="border-t-4 border-gray-300 text-gray-500" @endif
                    >
                        @foreach ($group as $player)
                            @php
                                $points = $player->wins + $player->ties / 2;
                                $percentage = $player->games_played ? 100 * $points / $player->games_played : 0;
                                $isRanked = $loop->parent->first;
                            @endphp
                            <tr class="odd:bg-white even:bg-gray-50">
                                <td class="px-1 py-1 whitespace-nowrap">
                                    <a href="{{ route('players.show', $player->id) }}">{{ $player->full_name }}</a>
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->rating ?? '—' }}
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['rating'][$player->id] ?? null" />
                                    @endif
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->games_played }}
                                </td>
                                <td class="px-1 py-1 whitespace-nowrap tabular-nums" data-sort="{{ $points }}">
                                    {{ number_format($points, 1) }}-{{ number_format($player->losses, 1) }}
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ number_format($percentage, 1) }}%
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['win_percentage'][$player->id] ?? null" />
                                    @endif
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->average_score }}
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['average_score'][$player->id] ?? null" />
                                    @endif
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->average_opponent_score }}
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->average_spread }}
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->best_score }}
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['best_score'][$player->id] ?? null" />
                                    @endif
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->bingos && $player->games_played ? number_format($player->bingos / $player->games_played, 2) : '—' }}
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['bingos'][$player->id] ?? null" />
                                    @endif
                                </td>
                                <td class="px-1 py-1 text-right whitespace-nowrap tabular-nums">
                                    {{ $player->phoniness !== null ? number_format(100 * $player->phoniness, 1).'%' : '—' }}
                                    @if ($isRanked)
                                        <x-rank-badge :rank="$badges['phoniness'][$player->id] ?? null" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        <form method="GET" class="mt-6 flex flex-wrap items-center gap-2 text-sm print:hidden">
            <input type="hidden" name="year" value="{{ $year }}" />
            <label for="min_games" class="text-gray-600">Minimum games</label>
            <input
                type="number"
                name="min_games"
                id="min_games"
                min="0"
                value="{{ $minimumGames }}"
                class="w-20 rounded border border-gray-300 px-1 py-1"
            />
            <x-form.button>Reload</x-form.button>
            <a href="{{ route('players.index', ['year' => $year]) }}">Calculate automatically</a>
        </form>
    @endif
</x-layouts.app>
