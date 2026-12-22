<x-layouts.app title="Bingo Statistics">
    <x-year-picker :year="$year" />

    <x-page-header title="Bingo Statistics" />
    <p class="-mt-4 mb-6 text-sm text-gray-500">{{ $year ? "For {$year}" : 'All games' }}</p>

    @if ($overall['total'] === 0)
        <p>There are no statistics available for this time period.</p>
    @else
        <h2 class="mb-2 text-2xl font-semibold">All Bingos</h2>
        <x-stat-table class="[&_td]:py-2 [&_th]:py-2 mb-8">
            <x-stat-row label="Total Bingos Played">{{ $overall['total'] }}</x-stat-row>
            <x-stat-row label="Average Score">{{ round($overall['average_score']) }}</x-stat-row>
            <x-stat-row label="Phonies">{{ $overall['phonies'] }} ({{ number_format($overall['phoniness'], 2) }}%)</x-stat-row>
        </x-stat-table>

        <h2 class="mb-2 text-2xl font-semibold">Best Bingos</h2>
        <x-bingo-table :bingos="$best" :sortable="false" class="mb-8" />

        <div class="mb-8 grid gap-8 md:grid-cols-2">
            <div>
                <h2 class="mb-2 text-2xl font-semibold">Common Bingos</h2>
                <table class="w-full border border-gray-300 text-sm">
                    <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                        <tr>
                            <x-sortable-th :sortable="false">Bingo</x-sortable-th>
                            <x-sortable-th :sortable="false" class="text-right">Times Played</x-sortable-th>
                            <x-sortable-th :sortable="false" class="text-right">Avg. Score</x-sortable-th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($commonest as $bingo)
                            <tr @class(['bg-red-100' => ! $bingo->is_valid, 'odd:bg-white even:bg-gray-50' => $bingo->is_valid])>
                                <td class="px-3 py-2 font-mono">
                                    <x-bingo-mark :valid="$bingo->is_valid" />{{ $bingo->word }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $bingo->times_played }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $bingo->average_score ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                <h2 class="mb-2 text-2xl font-semibold">Common Alphagrams</h2>
                <x-stem-table :rows="$alphagrams" heading="Alphagram" />
            </div>
        </div>

        <h2 class="mb-2 text-2xl font-semibold">Common Stems</h2>
        <div class="mb-8 grid gap-8 md:grid-cols-3">
            @foreach ($stems as $length => $rows)
                <div>
                    <h3 class="mb-2 text-xl font-semibold">{{ $length }}-Letter</h3>
                    <x-stem-table :rows="$rows" heading="Stem" />
                </div>
            @endforeach
        </div>

        <h2 class="mb-2 text-2xl font-semibold">Letter Frequency</h2>
        <x-chart
            type="letters"
            class="mb-8"
            height="350px"
            aria-label="How often each letter appears in bingos"
            :options="$letters"
        />

        <h2 class="mb-2 text-2xl font-semibold">Common Endings</h2>
        <x-chart
            type="tails"
            class="mb-8"
            height="640px"
            aria-label="The most common endings of bingos"
            :options="$tails"
        />
    @endif
</x-layouts.app>
