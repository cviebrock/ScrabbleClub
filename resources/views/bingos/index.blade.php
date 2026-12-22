<x-layouts.app title="Bingo Statistics">
    <x-year-picker :year="$year" />

    <x-page-header title="Bingo Statistics" />
    <p class="-mt-4 mb-6 text-sm text-gray-500">{{ $year ? "For {$year}" : 'All games' }}</p>

    @if ($overall['total'] === 0)
        <p>There are no statistics available for this time period.</p>
    @else
        <h2 class="mb-2 text-2xl font-semibold">All Bingos</h2>
        <x-stat-table class="mb-8">
            <x-stat-row label="Total Bingos Played">{{ $overall['total'] }}</x-stat-row>
            <x-stat-row label="Average Score">{{ round($overall['average_score']) }}</x-stat-row>
            <x-stat-row label="Phonies">{{ $overall['phonies'] }} ({{ number_format($overall['phoniness'], 2) }}%)</x-stat-row>
        </x-stat-table>

        <h2 class="mb-2 text-2xl font-semibold">Best Bingos</h2>
        <x-bingo-table :bingos="$best" class="mb-8" />

        <div class="mb-8 grid gap-8 md:grid-cols-2">
            <div>
                <h2 class="mb-2 text-2xl font-semibold">Common Bingos</h2>
                <table x-data="sortableTable" class="w-full border border-gray-300 text-sm">
                    <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="sortable border-b border-gray-300 px-3 py-2" @click="sort($el.cellIndex)">Bingo</th>
                            <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Times Played</th>
                            <th class="sortable border-b border-gray-300 px-3 py-2 text-right" @click="sort($el.cellIndex)">Avg. Score</th>
                        </tr>
                    </thead>
                    <tbody data-sortable>
                        @foreach ($commonest as $bingo)
                            <tr @class(['odd:bg-white even:bg-gray-50', 'text-red-700' => ! $bingo->is_valid])>
                                <td class="px-3 py-1 font-mono"><span class="mr-1 {{ $bingo->is_valid ? 'text-green-700' : 'text-red-700' }}">{{ $bingo->is_valid ? '✓' : '✗' }}</span>{{ $bingo->word }}</td>
                                <td class="px-3 py-1 text-right tabular-nums">{{ $bingo->times_played }}</td>
                                <td class="px-3 py-1 text-right tabular-nums">{{ $bingo->average_score ?: '—' }}</td>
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
        <x-chart type="letters" class="mb-8" height="350px" aria-label="How often each letter appears in bingos" :options="$letters" />

        <h2 class="mb-2 text-2xl font-semibold">Common Endings</h2>
        <x-chart type="tails" class="mb-8" height="640px" aria-label="The most common endings of bingos" :options="$tails" />
    @endif
</x-layouts.app>
