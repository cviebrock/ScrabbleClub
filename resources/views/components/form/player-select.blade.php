@props(['name', 'label', 'players', 'value' => null, 'hideLabel' => false, 'limit' => 0])

{{-- A labelled player picker that submits the chosen player's id. --}}
@php
    // Names such as games[0][opponent_id] are looked up (for old input and errors) as games.0.opponent_id.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '-', $key));
@endphp

<div class="space-y-1">
    <label
        for="{{ $id }}"
        @class(['block text-sm font-medium text-gray-700', 'sr-only' => $hideLabel])
    >{{ $label }}</label>
    <x-player-picker
        :id="$id"
        :name="$name"
        :players="$players"
        :selected="old($key, $value)"
        :limit="$limit"
        :invalid="$errors->has($key)"
        :attributes="$attributes->except('id')"
    />
    @error($key)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
