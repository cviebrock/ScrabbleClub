<x-layouts.app title="Players">
    <x-page-header title="Players">
        <x-slot:actions>
            <x-form.button type="button" onclick="window.location='{{ route('admin.players.create') }}'">
                Add Player</x-form.button>
        </x-slot:actions>
    </x-page-header>

    <table x-data="sortableTable({ column: 0, descending: false })" class="w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs tracking-wide text-gray-600 uppercase">
            <tr>
                <x-sortable-th sorted="ascending">Last Name</x-sortable-th>
                <x-sortable-th>First Name</x-sortable-th>
                <x-sortable-th>Email</x-sortable-th>
                <th class="border-b border-gray-300 px-3 py-2 text-right">Games</th>
                <th class="border-b border-gray-300 px-3 py-2 text-right">Bingos</th>
                <th class="border-b border-gray-300 px-3 py-2"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody data-sortable>
            @foreach ($players as $player)
                <tr class="odd:bg-white even:bg-gray-50">
                    <td class="px-3 py-1">{{ $player->lastname }}</td>
                    <td class="px-3 py-1">{{ $player->firstname }}</td>
                    <td class="px-3 py-1">{{ $player->email ?? '—' }}</td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $player->games_count }}</td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ $player->bingos_count }}</td>
                    <td class="space-x-4 px-3 py-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.players.edit', $player) }}">Edit</a>
                        @if ($player->games_count === 0 && $player->bingos_count === 0)
                            <x-confirm-delete
                                :action="route('admin.players.destroy', $player)"
                                :message="'Delete ' . $player->full_name . '?'"
                            />
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layouts.app>
