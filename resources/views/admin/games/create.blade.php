<x-layouts.app title="New games">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="New Games Entry" />

        <p class="mb-6 text-gray-600">
            Enter the games one player reported. When the other player's entry arrives with the same scores, the two are
            matched automatically.
        </p>

        <form method="POST" action="{{ route('admin.games.store') }}" class="space-y-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.player-select name="player_id" label="Player" :players="$players" />
                <div>
                    <x-form.input name="date" label="Date" type="date" :value="$date" required />
                    <p class="mt-1 text-xs text-gray-500">
                        <a href="{{ route('admin.games.index') }}">See the nights already entered</a>
                    </p>
                </div>
            </div>

            <fieldset>
                <legend class="mb-1 block text-sm font-medium text-gray-700">Games</legend>
                @error('games')
                    <p class="mb-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <table class="w-full text-sm">
                    <thead class="text-left text-xs tracking-wide text-gray-600 uppercase">
                        <tr>
                            <th class="w-28 px-1 pb-1">Score</th>
                            <th class="px-1 pb-1">Opponent</th>
                            <th class="w-28 px-1 pb-1">Opp. Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < $rows; $i++)
                            <tr class="align-top">
                                <td class="p-1">
                                    <input
                                        type="number"
                                        name="games[{{ $i }}][player_score]"
                                        min="0"
                                        max="{{ \App\Models\Game::MAXIMUM_SCORE }}"
                                        value="{{ old("games.$i.player_score") }}"
                                        aria-label="Score, game {{ $i + 1 }}"
                                        @class(['block w-full rounded border px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500', 'border-gray-300' => ! $errors->has("games.$i.player_score"), 'border-red-500' => $errors->has("games.$i.player_score")])
                                    />
                                    @error("games.$i.player_score")
                                        <p class="text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </td>
                                <td class="p-1">
                                    <x-form.player-select
                                        name="games[{{ $i }}][opponent_id]"
                                        label="Opponent, game {{ $i + 1 }}"
                                        :players="$players"
                                        hide-label
                                    />
                                </td>
                                <td class="p-1">
                                    <input
                                        type="number"
                                        name="games[{{ $i }}][opponent_score]"
                                        min="0"
                                        max="{{ \App\Models\Game::MAXIMUM_SCORE }}"
                                        value="{{ old("games.$i.opponent_score") }}"
                                        aria-label="Opponent's score, game {{ $i + 1 }}"
                                        @class(['block w-full rounded border px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500', 'border-gray-300' => ! $errors->has("games.$i.opponent_score"), 'border-red-500' => $errors->has("games.$i.opponent_score")])
                                    />
                                    @error("games.$i.opponent_score")
                                        <p class="text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </fieldset>

            <x-form.textarea
                name="bingos"
                label="Bingos"
                rows="3"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                placeholder="{{ $bingoPlaceholder }}"
                hint="Optional. A word and, if known, its score, separated by a space. Put each on its own line or separate them with commas. Scores are at least 55."
            />

            <div class="flex items-center gap-4">
                <x-form.button>Save Games</x-form.button>
                <a href="{{ route('admin.games.index') }}">Back to Games List</a>
            </div>
        </form>
    </div>
</x-layouts.app>
