<x-layouts.app :title="$player->full_name">
    <x-page-header :title="$player->full_name">
        <x-slot:subtitle>{{ $year ? "For {$year}" : 'All games' }}</x-slot:subtitle>
        <x-slot:actions>
            <x-year-picker :year="$year" />
        </x-slot:actions>
    </x-page-header>

    @php
        $query = $year ? ['year' => $year] : [];
    @endphp

    <h2 class="mb-2 text-2xl font-semibold">Player Statistics</h2>
    <x-stat-table class="mb-8">
        <x-stat-row label="Current Club Rating">
            {{ $currentRating }}
            <a href="{{ route('players.ratings', [$player, ...$query]) }}" class="ml-3 text-sm">calculations →</a>
        </x-stat-row>
        <x-stat-row label="Dates Played">{{ $summary->dates_played }}</x-stat-row>
        <x-stat-row label="Games Played">
            {{ $summary->games_played }}
            <a href="{{ route('players.games', [$player, ...$query]) }}" class="ml-3 text-sm">all games →</a>
        </x-stat-row>
        <x-stat-row label="Record">{{ number_format($summary->points, 1) }}-{{ number_format($summary->losses, 1) }}</x-stat-row>
        <x-stat-row label="Winning Percentage">{{ $summary->games_played ? number_format($summary->win_percentage, 1).'%' : '—' }}</x-stat-row>
        <x-stat-row label="Wins">{{ $summary->wins }}</x-stat-row>
        <x-stat-row label="Losses">{{ $summary->losses }}</x-stat-row>
        <x-stat-row label="Ties">{{ $summary->ties }}</x-stat-row>
        <x-stat-row label="Average Score">{{ $summary->average_score }}</x-stat-row>
        <x-stat-row label="Average Opp. Score">{{ $summary->average_opponent_score }}</x-stat-row>
        <x-stat-row label="Average Spread">{{ $summary->average_spread }}</x-stat-row>
    </x-stat-table>

    @if ($ratings->isNotEmpty())
        <h2 class="mb-2 text-2xl font-semibold">Club Rating</h2>
        <x-chart
            type="rating"
            class="mb-8"
            aria-label="{{ $player->full_name }}'s club rating over time"
            height="300px"
            :options="$ratingChart"
        />
    @endif

    <h2 class="mb-2 text-2xl font-semibold">Bingos</h2>
    <x-stat-table class="mb-8">
        <x-stat-row label="Bingos Played">
            {{ $bingos['count'] }}
            <a href="{{ route('players.bingos', [$player, ...$query]) }}" class="ml-3 text-sm">all bingos →</a>
        </x-stat-row>
        <x-stat-row label="Average Bingos / Game">{{ $summary->games_played ? number_format($bingos['count'] / $summary->games_played, 2) : '—' }}</x-stat-row>
        <x-stat-row label="Phoney Frequency">{{ $bingos['phoniness'] !== null ? number_format($bingos['phoniness'], 1).'%' : '—' }}</x-stat-row>
        <x-stat-row label="Highest Scoring Bingo">{{ $bingos['best']?->wordAndScore() ?? '—' }}</x-stat-row>
        <x-stat-row label="Lowest Scoring Bingo">{{ $bingos['worst']?->wordAndScore() ?? '—' }}</x-stat-row>
        <x-stat-row label="Highest Scoring Phoney">{{ $bingos['best_phoney']?->wordAndScore() ?? '—' }}</x-stat-row>
    </x-stat-table>

    @foreach ([
        'high_score'    => ['High Score', null],
        'high_loss'     => ['High Loss', null],
        'low_score'     => ['Low Score', null],
        'best_win'      => ['Best Win', 'biggest positive spread'],
        'worst_loss'    => ['Worst Loss', 'biggest negative spread'],
        'best_combined' => ['Best Combined', 'highest combined score'],
    ] as $key => [$heading, $note])
        <h2 class="mb-2 text-2xl font-semibold">
            {{ $heading }}
            @if ($note)
                <span class="text-base font-normal text-gray-500">{{ $note }}</span>
            @endif
        </h2>
        <x-game-table
            :games="collect([$highlights[$key]])->filter()"
            :combined="$key === 'best_combined'"
            :sortable="false"
        />
    @endforeach

    <h2 class="mb-2 text-2xl font-semibold">One-on-One History</h2>
    <div
        x-data="{
            html: '',
            loading: false,
            async load(id) {
                this.html = '';
                if (id === '') { return; }
                this.loading = true;
                const response = await fetch(`{{ route('players.versus', [$player, 'OPPONENT', ...$query]) }}`.replace('OPPONENT', id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                this.html = await response.text();
                this.loading = false;
            },
        }"
        @player-selected="load($event.detail.id)"
        class="mb-8"
    >
        <label for="opponent" class="mr-2 text-sm text-gray-600">Versus</label>
        <x-player-picker id="opponent" :players="$opponents" wrapper-class="inline-block w-64 align-middle" />
        <span x-show="loading" x-cloak class="ml-2 text-sm text-gray-500">Loading…</span>

        <div class="mt-4" x-html="html" x-show="html" x-cloak></div>
        <p class="mt-2 text-sm text-gray-500" x-show="! html && ! loading">
            Choose a player above to see your games against them.
        </p>
    </div>
</x-layouts.app>
