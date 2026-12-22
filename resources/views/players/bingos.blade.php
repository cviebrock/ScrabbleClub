<x-layouts.app :title="$player->full_name . ' | Bingos'">
    <x-year-picker :year="$year" />

    <x-page-header :title="'Bingos for ' . $player->full_name" />
    <p class="-mt-4 mb-6 text-sm text-gray-500">{{ $year ? "For {$year}" : 'All games' }}</p>

    <x-bingo-table :bingos="$bingos" :show-player="false" class="mb-6" />

    <a href="{{ route('players.show', [$player] + ($year ? ['year' => $year] : [])) }}">← Back to player details</a>
</x-layouts.app>
