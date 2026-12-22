<x-layouts.app :title="'Game Night Summary | ' . \App\Support\DisplayDate::format($date)">
    <x-page-header title="Game Night Summary">
        <x-slot:subtitle>For {{ \App\Support\DisplayDate::format($date) }}</x-slot:subtitle>
        <x-slot:actions>
            <form
                method="GET"
                action="{{ route('club.summary', $date) }}"
                class="flex items-center justify-end gap-2 text-sm print:hidden"
                x-data
                x-on:change="window.location = '{{ route('club.summary', 'DATE') }}'.replace('DATE', $event.target.value)"
            >
                <label for="date" class="text-gray-600">Show summary for</label>
                <select id="date" class="rounded border border-gray-300 px-2 py-1">
                    @foreach ($dates as $option)
                        <option value="{{ $option }}" @selected($option === $date)>
                            {{ \App\Support\DisplayDate::format($option) }}
                        </option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>
    </x-page-header>

    <h2 class="mb-2 text-2xl font-semibold">Overall Statistics</h2>
    <x-stat-table class="mb-8">
        <x-stat-row label="Players">{{ $overall['total_players'] }}</x-stat-row>
        <x-stat-row label="Games Played">{{ $overall['total_games'] }}</x-stat-row>
        <x-stat-row label="Average Score">{{ round($overall['average_score']) }}</x-stat-row>
    </x-stat-table>

    <h2 class="mb-2 text-2xl font-semibold">Performance</h2>
    <x-ratings-table
        :ratings="$ratings"
        :show-player="true"
        :show-date="false"
        :sorted-column="8"
        :sorted-descending="true"
        class="mb-8"
    />

    <h2 class="mb-2 text-2xl font-semibold">Best Bingos</h2>
    <x-bingo-table :bingos="$bingos" :show-date="false" class="mb-8" />

    <h2 class="mb-2 text-2xl font-semibold">All Games</h2>
    <x-game-table
        :games="$games"
        :mark-winners="false"
        :hide-date="true"
        :sorted-column="4"
        :sorted-descending="true"
    />
</x-layouts.app>
