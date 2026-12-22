@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php
    $id = $attributes->get('id', $name);
    $keepValue = ! in_array($type, ['password'], true);
@endphp

<div class="space-y-1">
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($keepValue) value="{{ old($name, $value) }}" @endif
        {{
            $attributes->class([
                'block w-full rounded border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
                'border-gray-300' => ! $errors->has($name),
                'border-red-500'  => $errors->has($name),
            ])
        }}
    />
    @if ($hint)
        <p class="text-xs text-gray-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
