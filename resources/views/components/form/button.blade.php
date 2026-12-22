@props(['type' => 'submit'])

<button
    type="{{ $type }}"
    {{ $attributes->class('inline-flex cursor-pointer items-center rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2') }}
>
    {{ $slot }}
</button>
