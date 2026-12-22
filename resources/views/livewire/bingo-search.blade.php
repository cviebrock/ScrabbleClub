<?php

use App\Models\Bingo;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Finds bingos by word, for the admin bingo list. Shows at most 25 results.
 */
new class extends Component
{
    public const MINIMUM_LENGTH = 3;

    public string $search = '';

    /**
     * @return Collection<int, Bingo>
     */
    #[Computed]
    public function results(): Collection
    {
        $term = mb_strtolower(trim($this->search));

        if (mb_strlen($term) < self::MINIMUM_LENGTH) {
            return new Collection;
        }

        return Bingo::query()
            ->with('player')
            ->where('word', 'like', '%' . addcslashes($term, '%_\\') . '%')
            ->orderByDesc('date')
            ->orderBy('word')
            ->orderByDesc('id')
            ->limit(25)
            ->get();
    }
};
?>

<div>
    <div class="mb-6 max-w-md space-y-1">
        <label for="search" class="block text-sm font-medium text-gray-700">Search</label>
        <input
            type="search"
            id="search"
            wire:model.live.debounce.300ms="search"
            autofocus
            autocomplete="off"
            placeholder="Start typing the bingo here"
            class="block w-full rounded border border-gray-300 px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-sky-500 focus:outline-none"
        />
        <p class="text-xs text-gray-500">
            Type at least {{ self::MINIMUM_LENGTH }} letters. At most 25 results are shown.
        </p>
    </div>

    @if (mb_strlen(trim($search)) >= self::MINIMUM_LENGTH)
        @if ($this->results->isEmpty())
            <p class="text-sm text-gray-500">No bingos match “{{ $search }}”.</p>
        @else
            <table class="w-full border border-gray-300 text-sm">
                <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
                    <tr>
                        <th class="border-b border-gray-300 px-3 py-2">Date</th>
                        <th class="border-b border-gray-300 px-3 py-2">Player</th>
                        <th class="border-b border-gray-300 px-3 py-2">Bingo</th>
                        <th class="border-b border-gray-300 px-3 py-2 text-right">Score</th>
                        <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->results as $bingo)
                        <tr
                            wire:key="bingo-{{ $bingo->id }}"
                            @class(['bg-red-100' => ! $bingo->is_valid, 'odd:bg-white even:bg-gray-50' => $bingo->is_valid])
                        >
                            <td class="px-3 py-1 whitespace-nowrap">
                                {{ \App\Support\DisplayDate::format($bingo->date) }}
                            </td>
                            <td class="px-3 py-1">{{ $bingo->player->full_name }}</td>
                            <td class="px-3 py-1 font-mono">
                                <x-bingo-mark :valid="$bingo->is_valid" />{{ $bingo->word }}
                            </td>
                            <td class="px-3 py-1 text-right tabular-nums">{{ $bingo->score ?? '—' }}</td>
                            <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                                <a href="{{ route('admin.bingos.edit', $bingo) }}">Edit</a>
                                <x-confirm-delete
                                    :action="route('admin.bingos.destroy', $bingo)"
                                    :message="'Delete the bingo ' . $bingo->word . '?'"
                                />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</div>
