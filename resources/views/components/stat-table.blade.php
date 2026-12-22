@props(['dividerStyles' => 'divide-gray-200'])

<table {{ $attributes->class('w-full max-w-xl text-sm') }}>
    <tbody class="divide-y {{ $dividerStyles }}">
        {{ $slot }}
    </tbody>
</table>
