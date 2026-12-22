@props(['name', 'label', 'players', 'value' => null])

{{-- A type-ahead player picker: a text box backed by a <datalist>, submitting the player's id. --}}
@php
    $id = $attributes->get('id', $name);
    $selected = old($name, $value);
    $byName = $players->pluck('id', 'full_name');
    $selectedName = $players->firstWhere('id', (int) $selected)?->full_name ?? '';
@endphp

<div class="space-y-1" x-data="{ ids: @js($byName), text: @js($selectedName), id: @js($selected) }">
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input type="text" id="{{ $id }}" list="{{ $id }}-list" autocomplete="off" placeholder="Start typing a name…"
           x-model="text" @input="id = ids[text.trim()] ?? ''"
           {{ $attributes->except('id')->class([
               'block w-full rounded border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
               'border-gray-300' => ! $errors->has($name),
               'border-red-500' => $errors->has($name),
           ]) }}>
    <input type="hidden" name="{{ $name }}" :value="id">
    <datalist id="{{ $id }}-list">
        @foreach ($players as $player)
            <option value="{{ $player->full_name }}"></option>
        @endforeach
    </datalist>
    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
