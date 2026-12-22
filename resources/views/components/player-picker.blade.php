@props(['players', 'id', 'name' => null, 'selected' => null, 'limit' => 0, 'invalid' => false, 'wrapperClass' => ''])

{{-- A type-ahead player picker (see resources/js/player-picker.js). Submits the player's id as `name`
     when one is given; otherwise it only fires the `player-selected` event. `limit` caps the matches shown (0 = all). --}}
@php
    $options = $players->map(fn ($player): array => ['id' => $player->id, 'name' => $player->full_name])->values();
    $selectedName = $options->firstWhere('id', (int) $selected)['name'] ?? '';
@endphp

<div
    class="relative {{ $wrapperClass }}"
    x-data="playerPicker({ players: @js($options), text: @js($selectedName), id: @js($selected === null ? '' : (int) $selected), limit: {{ (int) $limit }} })"
>
    <input
        type="text"
        id="{{ $id }}"
        autocomplete="off"
        placeholder="Start typing a name…"
        spellcheck="false"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="{{ $id }}-list"
        :aria-expanded="open"
        x-model="text"
        @input="typed()"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter="enter($event)"
        @keydown.escape="escape($event)"
        @focus="$nextTick(() => $el.select())"
        @blur="leave()"
        {{
            $attributes->class([
                'block w-full rounded border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
                'border-gray-300' => ! $invalid,
                'border-red-500'  => $invalid,
            ])
        }}
    />
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="id" />
    @endif
    <ul
        x-show="open"
        x-cloak
        x-ref="list"
        id="{{ $id }}-list"
        role="listbox"
        class="absolute left-0 z-30 mt-1 max-h-64 w-full min-w-48 overflow-y-auto rounded border border-gray-300 bg-white py-1 text-sm shadow-lg"
    >
        <template x-for="(player, index) in matches" :key="player.id">
            <li
                role="option"
                :aria-selected="index === active"
                @mousedown.prevent
                @click="choose(player)"
                @mousemove="active = index"
                :class="index === active ? 'bg-sky-600 text-white' : 'text-gray-900'"
                class="cursor-pointer px-3 py-1"
                x-text="player.name"
            ></li>
        </template>
    </ul>
</div>
