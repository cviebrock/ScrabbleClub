<x-layouts.app title="Edit game">
    <div class="mx-auto max-w-md">
        <x-page-header title="Edit Game" />

        @if ($game->isComplete())
            <p class="mb-4 rounded border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900">
                This game is matched, so the same change is made to the other player's entry.
            </p>
        @endif

        <form method="POST" action="{{ route('admin.games.update', $game) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="date" label="Date" type="date" :value="$game->date->toDateString()" required />
            <x-form.player-select name="player_id" label="Player" :players="$players" :value="$game->player_id" />
            <x-form.input
                name="player_score"
                label="Player Score"
                type="number"
                min="0"
                max="{{ \App\Models\Game::MAXIMUM_SCORE }}"
                :value="$game->player_score"
                required
            />
            <x-form.player-select name="opponent_id" label="Opponent" :players="$players" :value="$game->opponent_id" />
            <x-form.input
                name="opponent_score"
                label="Opponent Score"
                type="number"
                min="0"
                max="{{ \App\Models\Game::MAXIMUM_SCORE }}"
                :value="$game->opponent_score"
                required
            />

            <div class="flex items-center gap-4">
                <x-form.button>Save Changes</x-form.button>
                <a href="{{ route('admin.games.night', $game->date->toDateString()) }}">Back to Games List</a>
            </div>
        </form>
    </div>
</x-layouts.app>
