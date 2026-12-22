<x-layouts.app>
    <div class="grid gap-10 md:grid-cols-[minmax(0,1fr)_19.5rem]">
        <div>
            @if ($page)
                <x-page-header :title="$page->title" />

                <div class="markdown">{{ $page->bodyHtmlWith('[Find out more …]('.route('about').')') }}</div>
            @else
                <x-page-header :title="config('scrabble.club_name')" />
            @endif

            @if ($news->isNotEmpty())
                <h2 class="mt-10 mb-4 border-b border-gray-300 pb-1 text-2xl font-semibold">Latest News</h2>

                <div class="space-y-8">
                    @foreach ($news as $item)
                        <x-news.summary :news="$item" heading="h3" />
                    @endforeach
                </div>

                <p class="mt-6"><a href="{{ route('news.index') }}">News archive →</a></p>
            @endif
        </div>

        @if ($night)
            <aside class="space-y-5 self-start rounded-lg border border-sky-200 bg-sky-50 px-3 py-4 text-sm">
                <h2 class="text-xl font-semibold">
                    Last Week’s Statistics
                    <span class="block text-sm font-normal text-gray-500">{{ \Illuminate\Support\Carbon::parse($night->date)->format('M j, Y') }}</span>
                </h2>

                <x-stat-table class="max-w-none">
                    <x-stat-row label="Players">{{ $nightOverall['total_players'] }}</x-stat-row>
                    <x-stat-row label="Games">{{ $nightOverall['total_games'] }}</x-stat-row>
                    <x-stat-row label="Average Score">{{ round($nightOverall['average_score']) }}</x-stat-row>
                </x-stat-table>

                @if ($nightBingos->isNotEmpty())
                    <div>
                        <h3 class="mb-1 font-semibold">Bingos</h3>
                        <table class="w-full">
                            <tbody class="divide-y divide-sky-200">
                                @foreach ($nightBingos as $bingo)
                                    <tr @class(['bg-red-100' => ! $bingo->is_valid])>
                                        <td class="py-1 pr-2 whitespace-nowrap">{{ $bingo->player->full_name }}</td>
                                        <td class="py-1 pr-2 font-mono">
                                            <x-bingo-mark :valid="$bingo->is_valid" />{{ $bingo->word }}
                                        </td>
                                        <td class="py-1 text-right tabular-nums">{{ $bingo->score }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div>
                    <h3 class="mb-1 font-semibold">High Scores</h3>
                    <table class="w-full">
                        <tbody class="divide-y divide-sky-200">
                            @foreach ($nightHighScores as $game)
                                <tr>
                                    <td class="py-1 pr-2">{{ $game->player->full_name }}</td>
                                    <td class="py-1 text-right tabular-nums">{{ $game->player_score }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($nightBestPerformances->isNotEmpty())
                    <div>
                        <h3 class="mb-1 font-semibold">Best Performances</h3>
                        <table class="w-full">
                            <tbody class="divide-y divide-sky-200">
                                @foreach ($nightBestPerformances as $rating)
                                    <tr>
                                        <td class="py-1 pr-2 whitespace-nowrap">{{ $rating->player->full_name }}</td>
                                        <td class="py-1 pr-2 whitespace-nowrap tabular-nums">
                                            {{ number_format($rating->games_won, 1) }}-{{ number_format($rating->games_played - $rating->games_won, 1) }}
                                        </td>
                                        <td class="py-1 pr-2 text-right tabular-nums">
                                            {{ sprintf('%+d', $rating->delta) }}
                                        </td>
                                        <td class="py-1 text-right text-gray-500 tabular-nums">
                                            {{ $rating->performance_rating }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <a
                    href="{{ route('club.summary', $night->date) }}"
                    class="inline-block rounded bg-sky-600 px-3 py-1.5 font-medium text-white no-underline hover:bg-sky-700 hover:no-underline"
                >Weekly Summaries →</a>
            </aside>
        @endif
    </div>
</x-layouts.app>
