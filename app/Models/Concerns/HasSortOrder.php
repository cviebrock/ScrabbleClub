<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Models kept in a manual order by a `sort_order` column, moved up and down one place at a time.
 * Models that are ordered within a parent (resources within a group) override `sortSiblings()`.
 *
 * @property int $sort_order
 */
trait HasSortOrder
{
    /**
     * The sort order for a new model, placing it last among its siblings.
     */
    public function nextSortOrder(): int
    {
        $last = $this->sortSiblings()->max('sort_order');

        return $last === null ? 0 : ((int) $last) + 1;
    }

    /**
     * Swap places with the neighbour above or below. The siblings are renumbered in order so
     * that gaps and duplicate values in old data cannot stop a move working.
     */
    public function move(string $direction): void
    {
        DB::transaction(function () use ($direction): void {
            $siblings = $this->sortSiblings()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->values();

            $position = $siblings->search(fn (self $sibling): bool => $sibling->is($this));

            if ($position === false) {
                return;
            }

            $target = $direction === 'up' ? $position - 1 : $position + 1;

            if (! isset($siblings[$target])) {
                return;
            }

            $ordered = $siblings->all();
            [$ordered[$position], $ordered[$target]] = [$ordered[$target], $ordered[$position]];

            foreach ($ordered as $index => $sibling) {
                if ($sibling->sort_order !== $index) {
                    $sibling->forceFill(['sort_order' => $index])->save();
                }
            }
        });
    }

    public function isFirst(): bool
    {
        return ! $this->sortSiblings()->where('sort_order', '<', $this->sort_order)->exists();
    }

    public function isLast(): bool
    {
        return ! $this->sortSiblings()->where('sort_order', '>', $this->sort_order)->exists();
    }

    /**
     * Every model in the same ordered list, including this one.
     *
     * @return Builder<static>
     */
    protected function sortSiblings(): Builder
    {
        return static::query();
    }
}
