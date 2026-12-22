@if ($played === 0)
    <p class="text-sm text-gray-500">No matching games.</p>
@else
    <x-stat-table class="mb-4">
        <x-stat-row label="Games Played">{{ $played }}</x-stat-row>
        <x-stat-row label="Record">{{ number_format($wins + $ties / 2, 1) }}-{{ number_format($losses, 1) }}</x-stat-row>
        <x-stat-row label="Winning Percentage">{{ number_format(100 * ($wins + $ties / 2) / $played, 1) }}%</x-stat-row>
        <x-stat-row label="Wins / Losses / Ties">{{ $wins }} / {{ $losses }} / {{ $ties }}</x-stat-row>
        <x-stat-row label="Average Score">{{ $averageScore }}</x-stat-row>
        <x-stat-row label="Average Opp. Score">{{ $averageAgainst }}</x-stat-row>
        <x-stat-row label="Average Spread">{{ $averageSpread }}</x-stat-row>
    </x-stat-table>

    <x-game-table :games="$games" :sorted-column="0" :sorted-descending="true" />
@endif
