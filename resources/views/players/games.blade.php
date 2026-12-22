<x-layouts.app :title="$player->full_name . ' | Games'">
    <x-year-picker :year="$year" />

    <x-page-header :title="'Games for ' . $player->full_name" />
    <p class="-mt-4 mb-6 text-sm text-gray-500">{{ $year ? "For {$year}" : 'All games' }}</p>

    <x-game-table :games="$games" :sorted-column="0" :sorted-descending="true" />

    <a href="{{ route('players.show', [$player] + ($year ? ['year' => $year] : [])) }}">← Back to player details</a>
</x-layouts.app>
