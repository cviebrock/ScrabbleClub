<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Support\BingoAnalysis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The Bingo Statistics page, for one year or for all time.
 */
class BingoStatistics
{
    public function __construct(private readonly ?int $year = null) {}

    /**
     * @return array{total: int, average_score: float, valid: int, phonies: int, phoniness: float}
     */
    public function overall(): array
    {
        $row = $this->bingos()->toBase()->selectRaw('count(*) as total, avg(score) as average_score, count(*) filter (where is_valid) as valid')->first();
        $total = (int) $row->total;

        return [
            'total'         => $total,
            'average_score' => (float) $row->average_score,
            'valid'         => (int) $row->valid,
            'phonies'       => $total - (int) $row->valid,
            'phoniness'     => $total === 0 ? 0.0 : 100 * (1 - $row->valid / $total),
        ];
    }

    /**
     * @return Collection<int, Bingo>
     */
    public function best(int $limit = 30): Collection
    {
        return $this->bingos()->with('player')->orderByRaw('score desc nulls last')->orderByDesc('date')->limit($limit)->get();
    }

    /**
     * The most played words.
     *
     * @return \Illuminate\Support\Collection<int, \stdClass>
     */
    public function commonest(int $limit = 15): \Illuminate\Support\Collection
    {
        /** @var \Illuminate\Support\Collection<int, \stdClass> $commonest */
        $commonest = $this->bingos()->toBase()
            ->groupBy('word')
            ->orderByDesc('times_played')
            ->orderByRaw('average_score desc nulls last')
            ->orderBy('word')
            ->limit($limit)
            ->selectRaw('word, count(*) as times_played, round(avg(score)) as average_score, bool_and(is_valid) as is_valid')
            ->get()
            ->map(fn (object $row): object => (object) [
                'word'          => mb_strtoupper($row->word),
                'times_played'  => (int) $row->times_played,
                'average_score' => $row->average_score === null ? null : (int) $row->average_score,
                'is_valid'      => (bool) $row->is_valid,
            ]);

        return $commonest;
    }

    public function analysis(): BingoAnalysis
    {
        return new BingoAnalysis(
            $this->bingos()->toBase()->select(['word', 'score'])->orderBy('id')->cursor()->map(fn (object $row): array => [$row->word, $row->score]),
        );
    }

    /**
     * @return Builder<Bingo>
     */
    private function bingos(): Builder
    {
        return Bingo::query()->when($this->year, fn (Builder $query) => $query->whereBetween('date', ["{$this->year}-01-01", "{$this->year}-12-31"]));
    }
}
