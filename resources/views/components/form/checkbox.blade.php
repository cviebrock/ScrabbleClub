@props(['name', 'label', 'checked' => false])

<label class="flex items-center gap-2 text-sm text-gray-700">
    <input type="hidden" name="{{ $name }}" value="0" />
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($name, $checked))
        {{ $attributes->class('rounded border-gray-300') }}
    />
    {{ $label }}
</label>
