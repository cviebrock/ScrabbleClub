<?php

namespace App\Queries;

use App\Models\Game;
use App\Models\News;
use App\Models\Word;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Every public page worth listing in the sitemap, with how often it changes and how important it is.
 *
 * @phpstan-type SitemapUrl array{loc: string, lastmod?: string, changefreq?: string, priority?: string}
 */
class SitemapUrls
{
    /**
     * The pages of a player, each also available for one year with `?year=`.
     */
    private const array PLAYER_ROUTES = ['players.show', 'players.games', 'players.bingos', 'players.ratings'];

    /**
     * @return list<SitemapUrl>
     */
    public function all(): array
    {
        return [
            ...$this->site(),
            ...$this->news(),
            ...$this->club(),
            ...$this->players(),
            ...$this->bingos(),
            ...$this->wordLists(),
        ];
    }

    /**
     * @return list<SitemapUrl>
     */
    private function site(): array
    {
        return [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => route('pages.show', 'privacy'), 'changefreq' => 'yearly'],
            ['loc' => route('resources.index'), 'changefreq' => 'monthly', 'priority' => '0.5'],
        ];
    }

    /**
     * The news archive and each active item. An item changes less often, and matters less, the older it is.
     *
     * @return list<SitemapUrl>
     */
    private function news(): array
    {
        $urls = [['loc' => route('news.index'), 'changefreq' => 'weekly', 'priority' => '0.6']];

        foreach (News::query()->active()->get(['id', 'title', 'date', 'updated_at']) as $news) {
            $urls[] = $this->url(
                route('news.show', [$news, $news->slug]),
                ...$this->newsFrequency($news->date),
                lastmod: $news->updated_at?->toDateString(),
            );
        }

        return $urls;
    }

    /**
     * A sitemap entry, leaving out whichever of its optional parts are null.
     *
     * @return SitemapUrl
     */
    private function url(string $loc, ?string $lastmod = null, ?string $changefreq = null, ?string $priority = null): array
    {
        return [
            'loc' => $loc,
            ...($lastmod !== null ? ['lastmod' => $lastmod] : []),
            ...($changefreq !== null ? ['changefreq' => $changefreq] : []),
            ...($priority !== null ? ['priority' => $priority] : []),
        ];
    }

    /**
     * @return array{changefreq: string, priority: string}
     */
    private function newsFrequency(CarbonInterface $date): array
    {
        $age = $date->diff(now());

        return match (true) {
            $age->y > 0  => ['changefreq' => 'yearly', 'priority' => '0.2'],
            $age->m > 0  => ['changefreq' => 'monthly', 'priority' => '0.4'],
            $age->d > 15 => ['changefreq' => 'weekly', 'priority' => '0.6'],
            default      => ['changefreq' => 'daily', 'priority' => '0.8'],
        };
    }

    /**
     * The club statistics for all time and for each year, and the summary of each night with games.
     *
     * @return list<SitemapUrl>
     */
    private function club(): array
    {
        $urls = [['loc' => route('club')]];

        foreach ($this->years() as $year) {
            $urls[] = ['loc' => route('club', $year), 'lastmod' => $this->lastDayOf($year)];
        }

        foreach (GameNightSummary::dates() as $date) {
            $urls[] = ['loc' => route('club.summary', $date), 'lastmod' => $date];
        }

        return $urls;
    }

    /**
     * The players table for each year, and every page of every player who has played, for all time and for
     * each year they played in.
     *
     * @return list<SitemapUrl>
     */
    private function players(): array
    {
        $lastGames = Game::query()->toBase()
            ->selectRaw('extract(year from date)::int as year, max(date) as last_game')
            ->groupBy('year')
            ->pluck('last_game', 'year')
            ->map(fn (mixed $date): string => (string) $date);

        $urls = [];

        foreach ($this->years() as $year) {
            $urls[] = $this->url(
                route('players.index', ['year' => $year]),
                lastmod: $lastGames->get($year),
                priority: $year === config('scrabble.current_year') ? '0.8' : null,
            );
        }

        foreach ($this->yearsPlayed() as $playerId => $years) {
            foreach ([null, ...$years] as $year) {
                foreach (self::PLAYER_ROUTES as $name) {
                    $urls[] = ['loc' => route($name, array_filter(['player' => $playerId, 'year' => $year]))];
                }
            }
        }

        return $urls;
    }

    /**
     * The years each player has games in, newest first.
     *
     * @return array<int, list<int>>
     */
    private function yearsPlayed(): array
    {
        $rows = Game::query()->toBase()
            ->selectRaw('distinct player_id, extract(year from date)::int as year')
            ->orderBy('player_id')
            ->orderByDesc('year')
            ->get();

        $years = [];

        foreach ($rows as $row) {
            $years[(int) $row->player_id][] = (int) $row->year;
        }

        return $years;
    }

    /**
     * The bingo statistics for all time and for each year. A year that is over no longer changes.
     *
     * @return list<SitemapUrl>
     */
    private function bingos(): array
    {
        $urls = [['loc' => route('bingos.index')]];

        foreach ($this->years() as $year) {
            $url = ['loc' => route('bingos.index', ['year' => $year])];

            if ($year !== config('scrabble.current_year')) {
                $url += ['lastmod' => $this->lastDayOf($year), 'priority' => '0.2'];
            }

            $urls[] = $url;
        }

        return $urls;
    }

    /**
     * @return list<SitemapUrl>
     */
    private function wordLists(): array
    {
        $urls = [['loc' => route('word-lists.index'), 'changefreq' => 'yearly']];

        foreach (Word::COMMON_STEMS as $stem) {
            $urls[] = ['loc' => route('word-lists.stem', $stem), 'changefreq' => 'yearly', 'priority' => '0.2'];
        }

        return $urls;
    }

    /**
     * The years the club has used the site, newest first.
     *
     * @return list<int>
     */
    private function years(): array
    {
        return range(config('scrabble.current_year'), config('scrabble.first_year'));
    }

    /**
     * The last day of the year, or today if the year is not over, since a page cannot have changed in the future.
     */
    private function lastDayOf(int $year): string
    {
        return min(Game::yearBounds($year)[1], Carbon::today()->toDateString());
    }
}
