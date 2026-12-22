<x-layouts.app title="Edit bingo">
    <div class="mx-auto max-w-md">
        <x-page-header title="Edit bingo" />

        <form method="POST" action="{{ route('admin.bingos.update', $bingo) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="date" label="Date" type="date" :value="$bingo->date->toDateString()" required />
            <x-form.player-select name="player_id" label="Player" :players="$players" :value="$bingo->player_id" />
            <x-form.input name="word" label="Word" :value="$bingo->word" required class="font-mono uppercase" />
            <x-form.input
                name="score"
                label="Score"
                type="number"
                min="55"
                max="{{ \App\Models\Bingo::MAXIMUM_SCORE }}"
                :value="$bingo->score"
                hint="Leave blank if the score is not known."
            />

            <p class="text-sm text-gray-600">
                Currently counted as {{ $bingo->is_valid ? 'valid' : 'a phoney' }}. This is checked against the word
                list again when you save.
            </p>

            <div class="flex items-center gap-4">
                <x-form.button>Save Bingo</x-form.button>
                <a href="{{ route('admin.bingos.index') }}">Back to Bingo Search</a>
            </div>
        </form>
    </div>
</x-layouts.app>
