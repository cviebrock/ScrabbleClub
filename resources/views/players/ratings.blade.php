<x-layouts.app :title="$player->full_name . ' | Ratings'">
    <x-page-header :title="'Ratings for ' . $player->full_name">
        <x-slot:subtitle>{{ $year ? "For {$year}" : 'All games' }}</x-slot:subtitle>
        <x-slot:actions>
            <x-year-picker :year="$year" />
        </x-slot:actions>
    </x-page-header>

    <x-ratings-table :ratings="$ratings" class="mb-6" />

    <a href="{{ route('players.show', [$player, ...($year ? ['year' => $year] : [])]) }}">← Back to player details</a>
</x-layouts.app>
