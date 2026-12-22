<x-layouts.app title="Club Statistics">
    <x-page-header title="Club Statistics">
        <x-slot:subtitle>{{ $year ? "For {$year}" : 'All games' }}</x-slot:subtitle>
        <x-slot:actions>
            <x-year-picker :year="$year" :path="route('club')" />
        </x-slot:actions>
    </x-page-header>

    <h2 class="mb-2 text-2xl font-semibold">Overall Statistics</h2>
    <x-stat-table class="[&_td]:py-2 [&_th]:py-2 mb-8">
        <x-stat-row label="Dates Played">{{ $overall['total_dates'] }}</x-stat-row>
        <x-stat-row label="Average Players per Date">
            {{ round($overall['players_per_date']) }}
            @if ($attendance->isNotEmpty())
                <x-chart
                    type="attendance"
                    class="ml-3 inline-block align-middle"
                    style="width: 220px"
                    height="30px"
                    aria-label="Attendance on each club night"
                    :options="['points' => $attendance->map(fn ($night) => [$night->date, $night->players])->all()]"
                />
            @endif
        </x-stat-row>
        <x-stat-row label="Total Games Played">{{ $overall['total_games'] }}</x-stat-row>
        <x-stat-row label="Average Games / Night">{{ $overall['total_dates'] ? round($overall['total_games'] / $overall['total_dates']) : '—' }}</x-stat-row>
        <x-stat-row label="Average Score">{{ round($overall['average_score']) }}</x-stat-row>
        <x-stat-row label="Bingos Played">{{ $overall['total_bingos'] }}</x-stat-row>
        <x-stat-row label="Average Bingos / Game">
            {{ $overall['total_games'] ? number_format($overall['total_bingos'] / $overall['total_games'], 1) : '—' }}
            <span class="text-xs text-gray-500">both players combined</span>
        </x-stat-row>
        <x-stat-row label="Bingo Phoniness">{{ $overall['total_bingos'] ? number_format(100 * (1 - $overall['valid_bingos'] / $overall['total_bingos']), 1).'%' : '—' }}</x-stat-row>
    </x-stat-table>

    <h2 class="mb-2 text-2xl font-semibold">Highest Individual Scores</h2>
    <x-game-table :games="$records['high_scores']" :sortable="false" />

    <h2 class="mb-2 text-2xl font-semibold">Highest Losses</h2>
    <x-game-table :games="$records['high_losses']" :sortable="false" />

    <h2 class="mb-2 text-2xl font-semibold">Biggest Spreads</h2>
    <x-game-table :games="$records['biggest_spreads']" :sortable="false" />

    <h2 class="mb-2 text-2xl font-semibold">Highest Combined Scores</h2>
    <x-game-table :games="$records['highest_combined']" :sortable="false" :combined="true" />

    <h2 class="mb-2 text-2xl font-semibold">Best Bingos</h2>
    <x-bingo-table :bingos="$bingos" :sortable="false" />
</x-layouts.app>
