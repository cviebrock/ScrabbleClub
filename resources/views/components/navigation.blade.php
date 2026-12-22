@props(['menus' => []])

<header class="sticky top-0 z-50 overflow-x-clip bg-gray-700" x-data="{ mobileOpen: false }">
    <nav class="flex w-full items-center gap-6 px-4 py-2 sm:px-6" aria-label="Main">
        <a
            href="{{ route('home') }}"
            class="nav-link text-xl font-light tracking-tight"
        >{{ config('scrabble.club_name') }}</a>

        <ul class="hidden flex-1 items-center gap-1 md:flex">
            @foreach ($menus as $label => $items)
                <x-nav.dropdown :label="$label" :items="$items" />
            @endforeach
        </ul>

        @auth
            <div
                class="relative ml-auto hidden md:block"
                x-data="{ open: false }"
                @click.outside="open = false"
                @keydown.escape.window="open = false"
            >
                <button
                    type="button"
                    @click="open = ! open"
                    :aria-expanded="open"
                    aria-haspopup="true"
                    class="nav-link inline-flex items-center gap-1 rounded px-3 py-2 text-sm font-medium"
                >
                    <span class="max-w-[12rem] truncate">{{ auth()->user()->name }}</span>
                    <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                </button>
                <ul
                    x-show="open"
                    x-cloak
                    x-transition.origin.top.right
                    class="absolute top-full right-0 z-20 mt-1 w-48 rounded-md border border-gray-200 bg-gray-100 py-1 shadow-lg"
                >
                    @if (Route::has('account.edit'))
                        <li>
                            <a href="{{ route('account.edit') }}" class="sub-nav-link block px-4 py-2 text-sm"
                                >My Account</a>
                        </li>
                    @endif
                    @if (Route::has('logout'))
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="sub-nav-link block w-full px-4 py-2 text-left text-sm">
                                    Log out
                                </button>
                            </form>
                        </li>
                    @endif
                </ul>
            </div>
        @else
            @if (Route::has('login'))
                <a
                    href="{{ route('login') }}"
                    class="nav-link ml-auto hidden rounded px-3 py-2 text-sm font-medium md:inline-block"
                >Log in</a>
            @endif
        @endauth

        <button
            type="button"
            @click="mobileOpen = ! mobileOpen"
            :aria-expanded="mobileOpen"
            aria-controls="mobile-menu"
            aria-label="Toggle menu"
            class="ml-auto rounded p-2 text-gray-300 hover:bg-gray-600 hover:text-gray-50 md:hidden"
        >
            <svg x-show="! mobileOpen" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            <svg
                x-show="mobileOpen"
                x-cloak
                class="size-6"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.5"
                aria-hidden="true"
            ><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
        </button>
    </nav>

    <div
        id="mobile-menu"
        x-show="mobileOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0 opacity-100"
        x-transition:leave-end="translate-x-full opacity-0"
        class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t border-gray-200 bg-gray-500 px-4 pb-4 shadow-md sm:px-6 md:hidden"
    >
        @foreach ($menus as $label => $items)
            <div class="py-2">
                <p class="px-2 py-1 text-sm font-semibold tracking-wide text-gray-50 uppercase">{{ $label }}</p>
                <ul class="border-b border-gray-400 py-1">
                    @foreach ($items as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                class="block rounded px-4 py-2 text-sm text-gray-300 no-underline hover:bg-sky-600 hover:text-sky-50"
                            >{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div>
            @auth
                <p class="px-2 py-1 text-sm font-semibold tracking-wide text-gray-50 uppercase">
                    {{ auth()->user()->name }}
                </p>
                <ul class="py-1">
                    @if (Route::has('account.edit'))
                        <li>
                            <a
                                href="{{ route('account.edit') }}"
                                class="block rounded px-4 py-2 text-sm text-gray-300 no-underline hover:bg-sky-600 hover:text-sky-50"
                            >My Account</a>
                        </li>
                    @endif
                    @if (Route::has('logout'))
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="block w-full rounded px-4 py-2 text-left text-sm text-gray-300 hover:bg-sky-600 hover:text-sky-50"
                                >
                                    Log out
                                </button>
                            </form>
                        </li>
                    @endif
                </ul>
            @else
                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="block rounded px-2 py-2 text-sm font-semibold text-gray-50 no-underline hover:bg-sky-600 hover:text-sky-50"
                    >Log in</a>
                @endif
            @endauth
        </div>
    </div>
</header>
