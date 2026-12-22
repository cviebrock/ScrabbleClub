<x-layouts.app :title="$player->exists ? 'Edit player' : 'New player'">
    <div class="mx-auto max-w-md">
        <x-page-header :title="$player->exists ? 'Edit player' : 'New player'" />

        <form
            method="POST"
            action="{{ $player->exists ? route('admin.players.update', $player) : route('admin.players.store') }}"
            class="space-y-4"
        >
            @csrf
            @if ($player->exists)
                @method('PUT')
            @endif

            <x-form.input name="firstname" label="First name" :value="$player->firstname" required />
            <x-form.input name="lastname" label="Last name" :value="$player->lastname" required />
            <x-form.input
                name="email"
                label="Email address"
                type="email"
                :value="$player->email"
                hint="Optional. Not shown publicly."
            />
            <x-form.input
                name="initial_rating"
                label="Initial rating"
                type="number"
                min="0"
                max="3000"
                :value="$player->exists ? $player->initial_rating : config('scrabble.initial_rating')"
                hint="The rating they start with on their first rated night. Changing it later only takes effect when ratings are recalculated from that night."
                required
            />

            <div class="flex items-center gap-4">
                <x-form.button>{{ $player->exists ? 'Save Player' : 'Add Player' }}</x-form.button>
                <a href="{{ route('admin.players.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
