@props(['label', 'items' => []])

<li class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="true"
        class="nav-link inline-flex items-center gap-1 rounded px-3 py-2 text-sm font-medium"
    >
        {{ $label }}
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
    </button>
    <ul
        x-show="open"
        x-cloak
        x-transition.origin.top.left
        class="absolute top-full left-0 z-20 mt-1 w-56 rounded-md border border-gray-200 bg-gray-100 py-1 shadow-lg"
    >
        @foreach ($items as $item)
            <li><a href="{{ $item['href'] }}" class="sub-nav-link block px-4 py-2 text-sm">{{ $item['label'] }}</a></li>
        @endforeach
    </ul>
</li>
