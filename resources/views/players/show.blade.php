<x-layouts.app :title="$player->full_name">
    <x-year-picker :year="$year" />

    <x-page-header :title="$player->full_name" />

    <p class="-mt-4 mb-6 text-sm text-gray-500">{{ $year ? "For {$year}" : 'All games' }}</p>

    @php
        $points = $summary->wins + $summary->ties / 2;
        $query = $year ? ['year' => $year] : [];
    @endphp

    <h2 class="mb-2 text-2xl font-semibold">Player Statistics</h2>
    <x-stat-table class="mb-8">
        <x-stat-row label="Current Club Rating">
            {{ $currentRating }}
            <a href="{{ route('players.ratings', [$player] + $query) }}" class="ml-3 text-sm">calculations →</a>
        </x-stat-row>
        <x-stat-row label="Dates Played">{{ $summary->dates_played }}</x-stat-row>
        <x-stat-row label="Games Played">
            {{ $summary->games_played }}
            <a href="{{ route('players.games', [$player] + $query) }}" class="ml-3 text-sm">all games →</a>
        </x-stat-row>
        <x-stat-row label="Record">{{ number_format($points, 1) }}-{{ number_format($summary->losses, 1) }}</x-stat-row>
        <x-stat-row label="Winning Percentage">{{ $summary->games_played ? number_format(100 * $points / $summary->games_played, 1).'%' : '—' }}</x-stat-row>
        <x-stat-row label="Wins">{{ $summary->wins }}</x-stat-row>
        <x-stat-row label="Losses">{{ $summary->losses }}</x-stat-row>
        <x-stat-row label="Ties">{{ $summary->ties }}</x-stat-row>
        <x-stat-row label="Average Score">{{ $summary->average_score }}</x-stat-row>
        <x-stat-row label="Average Opp. Score">{{ $summary->average_opponent_score }}</x-stat-row>
        <x-stat-row label="Average Spread">{{ $summary->average_spread }}</x-stat-row>
    </x-stat-table>

    @if ($ratings->isNotEmpty())
        <h2 class="mb-2 text-2xl font-semibold">Club Rating</h2>
        <x-chart type="rating" class="mb-8" aria-label="{{ $player->full_name }}'s club rating over time" height="300px" :options="$ratingChart" />
    @endif

    <h2 class="mb-2 text-2xl font-semibold">Bingos</h2>
    <x-stat-table class="mb-8">
        <x-stat-row label="Bingos Played">
            {{ $bingos['count'] }}
            <a href="{{ route('players.bingos', [$player] + $query) }}" class="ml-3 text-sm">all bingos →</a>
        </x-stat-row>
        <x-stat-row label="Average Bingos / Game">{{ $summary->games_played ? number_format($bingos['count'] / $summary->games_played, 2) : '—' }}</x-stat-row>
        <x-stat-row label="Phoney Frequency">{{ $bingos['count'] ? number_format(100 * $bingos['phoney'] / $bingos['count'], 1).'%' : '—' }}</x-stat-row>
        <x-stat-row label="Highest Scoring Bingo">{{ $bingos['best']?->wordAndScore() ?? '—' }}</x-stat-row>
        <x-stat-row label="Lowest Scoring Bingo">{{ $bingos['worst']?->wordAndScore() ?? '—' }}</x-stat-row>
        <x-stat-row label="Highest Scoring Phoney">{{ $bingos['best_phoney']?->wordAndScore() ?? '—' }}</x-stat-row>
    </x-stat-table>

    @foreach ([
        'high_score' => ['High Score', null],
        'high_loss' => ['High Loss', null],
        'low_score' => ['Low Score', null],
        'best_win' => ['Best Win', 'biggest positive spread'],
        'worst_loss' => ['Worst Loss', 'biggest negative spread'],
        'best_combined' => ['Best Combined', 'highest combined score'],
    ] as $key => [$heading, $note])
        <h2 class="mb-2 text-2xl font-semibold">{{ $heading }} @if ($note)<span class="text-base font-normal text-gray-500">{{ $note }}</span>@endif</h2>
        <x-game-table :games="collect([$highlights[$key]])->filter()" :combined="$key === 'best_combined'" :sortable="false" />
    @endforeach

    <h2 class="mb-2 text-2xl font-semibold">One-on-One History</h2>
    <div x-data="{
            opponents: @js($opponents->pluck('id', 'full_name')),
            html: '',
            loading: false,
            async load(event) {
                const id = this.opponents[event.target.value.trim()];
                this.html = '';
                if (id === undefined) { return; }
                this.loading = true;
                const response = await fetch(`{{ route('players.versus', [$player, 'OPPONENT'] + $query) }}`.replace('OPPONENT', id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                this.html = await response.text();
                this.loading = false;
            },
        }" class="mb-8">
        <label for="opponent" class="mr-2 text-sm text-gray-600">Versus</label>
        <input id="opponent" list="opponent-names" autocomplete="off" placeholder="Start typing a name…" @input="load($event)"
               class="w-64 rounded border border-gray-300 px-2 py-1 text-sm">
        <datalist id="opponent-names">
            @foreach ($opponents as $opponent)
                <option value="{{ $opponent->full_name }}"></option>
            @endforeach
        </datalist>
        <span x-show="loading" x-cloak class="ml-2 text-sm text-gray-500">Loading…</span>

        <div class="mt-4" x-html="html" x-show="html" x-cloak></div>
        <p class="mt-2 text-sm text-gray-500" x-show="! html && ! loading">Choose a player above to see your games against them.</p>
    </div>
</x-layouts.app>
