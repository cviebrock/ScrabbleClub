<x-layouts.app title="Games">
    <x-page-header title="Games">
        <x-slot:actions>
            <x-form.button type="button" onclick="window.location='{{ route('admin.games.create') }}'">
                Add New Games</x-form.button>
        </x-slot:actions>
    </x-page-header>

    <table x-data="sortableTable({ column: 0, descending: true })" class="w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
            <tr>
                <x-sortable-th sorted="descending">Date</x-sortable-th>
                <x-sortable-th class="text-right">Players</x-sortable-th>
                <x-sortable-th class="text-right">Complete Games</x-sortable-th>
                <x-sortable-th class="text-right">Unmatched Games</x-sortable-th>
                <x-sortable-th>Ratings</x-sortable-th>
                <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody data-sortable>
            @foreach ($nights as $night)
                @php
                    $date = substr((string) $night->date, 0, 10);
                    $rated = $ratings->get($date);
                    $upToDate = $night->complete_games > 0
                        && $rated !== null
                        && (int) $rated->players === (int) $night->rated_players
                        && (int) $rated->games_played === 2 * (int) $night->complete_games;
                    $status = match (true) {
                        $night->complete_games == 0 => 'No complete games',
                        $upToDate                   => 'Up to date',
                        default                     => 'Needs updating',
                    };
                @endphp
                <tr class="odd:bg-white even:bg-gray-50">
                    <td class="px-3 py-1 whitespace-nowrap" data-sort="{{ $date }}">
                        <a href="{{ route('admin.games.night', $date) }}">{{ \Illuminate\Support\Carbon::parse($date)->format('d-M-Y') }}</a>
                    </td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $night->players }}</td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $night->complete_games }}</td>
                    <td @class(['px-3 py-1 text-right tabular-nums', 'bg-red-100 font-medium text-red-800' => $night->unmatched_games > 0])>
                        {{ $night->unmatched_games }}
                    </td>
                    <td @class(['px-3 py-1', 'text-gray-500' => $night->complete_games == 0, 'text-green-800' => $upToDate, 'text-amber-800' => $night->complete_games > 0 && ! $upToDate])>
                        {{ $status }}
                    </td>
                    <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.games.night', $date) }}">View</a>
                        @if ($upToDate)
                            <a href="{{ route('admin.games.ratings', $date) }}">View Ratings</a>
                        @elseif ($night->complete_games > 0)
                            <form
                                method="POST"
                                action="{{ route('admin.games.ratings.update', $date) }}"
                                class="inline"
                            >
                                @csrf
                                <button type="submit" class="cursor-pointer text-sky-700 hover:underline">
                                    Update Ratings
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layouts.app>
