<x-layouts.app :title="$player->full_name . ' | Bingos'">
    <x-page-header :title="'Bingos for ' . $player->full_name">
        <x-slot:subtitle>{{ $year ? "For {$year}" : 'All games' }}</x-slot:subtitle>
        <x-slot:actions>
            <x-year-picker :year="$year" />
        </x-slot:actions>
    </x-page-header>

    <x-bingo-table :bingos="$bingos" :show-player="false" class="mb-6" />

    <a href="{{ route('players.show', [$player, ...($year ? ['year' => $year] : [])]) }}">← Back to player details</a>
</x-layouts.app>
