<x-layouts.app :title="$player->full_name . ' | Games'">
    <x-page-header :title="'Games for ' . $player->full_name">
        <x-slot:subtitle>{{ $year ? "For {$year}" : 'All games' }}</x-slot:subtitle>
        <x-slot:actions>
            <x-year-picker :year="$year" />
        </x-slot:actions>
    </x-page-header>

    <x-game-table :games="$games" :sorted-column="0" :sorted-descending="true" />

    <a href="{{ route('players.show', [$player, ...($year ? ['year' => $year] : [])]) }}">← Back to player details</a>
</x-layouts.app>
