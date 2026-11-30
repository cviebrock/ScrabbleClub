@props(['menus' => []])

<header class="sticky top-0 z-50 overflow-x-clip bg-gray-700" x-data="{ mobileOpen: false }">
    <nav class="flex w-full items-center gap-6 px-4 py-3 sm:px-6" aria-label="Main">
        <a href="{{ route('home') }}" class="text-xl font-light tracking-tight nav-link">{{ config('scrabble.club_name') }}</a>

        <ul class="hidden flex-1 items-center gap-1 md:flex">
            @foreach ($menus as $label => $items)
                <x-nav.dropdown :label="$label" :items="$items" />
            @endforeach
        </ul>

        <a href="#" class="ml-auto hidden rounded px-3 py-2 text-sm font-medium nav-link md:inline-block">Log in</a>

        <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-controls="mobile-menu" aria-label="Toggle menu"
                class="ml-auto rounded p-2 hover:bg-gray-600 text-gray-300 hover:text-gray-50 md:hidden">
            <svg x-show="!mobileOpen" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            <svg x-show="mobileOpen" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </nav>

    <div id="mobile-menu" x-show="mobileOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="translate-x-full opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="translate-x-0 opacity-100"
         x-transition:leave-end="translate-x-full opacity-0"
         class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t bg-gray-500 border-gray-200 px-4 pb-4 shadow-md sm:px-6 md:hidden">
        @foreach ($menus as $label => $items)
            <div class="py-2">
                <p class="px-2 py-1 text-sm font-semibold uppercase tracking-wide text-gray-50">{{ $label }}</p>
                <ul class="border-b border-gray-400 py-1">
                    @foreach ($items as $item)
                        <li><a href="#" class="block rounded px-4 py-2 text-sm no-underline text-gray-300 hover:bg-sky-600 hover:text-sky-50">{{ $item }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div>
            <a href="#" class="block rounded px-2 py-2 text-sm font-semibold no-underline text-gray-50 hover:bg-sky-600 hover:text-sky-50">Log in</a>
        </div>
    </div>
</header>
