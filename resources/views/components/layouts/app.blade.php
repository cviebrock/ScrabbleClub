@props(['title' => null])

@php
    $menus = [
        'About' => [
            ['About the Club', 'about'],
            ['News Archive', 'news.index'],
        ],
        'Statistics' => [
            ['Club Statistics', 'club'],
            ['Players', 'players.index'],
            ['Bingos', 'bingos.index'],
        ],
        'Resources' => [
            ['Resources & Links', 'resources.index'],
            ['Word Lists', 'word-lists.index'],
        ],
    ];

    if (auth()->check()) {
        $menus['Administration'] = [
            ['Players', 'admin.players.index'],
            ['Games', 'admin.games.index'],
            ['News', 'admin.news.index'],
            ['Bingos', 'admin.bingos.index'],
            ['Resources', 'admin.resource-groups.index'],
            ['Housekeeping', 'admin.housekeeping'],
        ];
    }

    // Only link to pages that exist, so the menu fills out as each phase of the port lands.
    $menus = collect($menus)
        ->map(fn (array $items) => collect($items)
            ->filter(fn (array $item) => Route::has($item[1]))
            ->map(fn (array $item) => ['label' => $item[0], 'href' => route($item[1])])
            ->values()
            ->all())
        ->filter()
        ->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $title ? $title.' | ' : '' }}{{ config('scrabble.club_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-gray-900 antialiased">
    <x-navigation :menus="$menus" />

    <main class="mx-auto w-full max-w-[960px] flex-1 px-4 py-8 sm:px-6">
        <x-flash />

        {{ $slot }}
    </main>

    <footer class="border-t border-t-gray-500 bg-gray-200 text-gray-500">
        <div class="flex w-full flex-col gap-4 px-4 py-4 text-gray-600 sm:px-6 md:flex-row-reverse md:gap-8">
            <div class="shrink-0 text-sm">
                <p class="md:text-right">
                    <a href="https://github.com/cviebrock/scrabbleclub" target="_blank"
                        >Scrabble Club Portal Software</a>
                    <span class="inline-block"> © 2012–{{ date('Y') }} Colin Viebrock </span>
                </p>
                <p class="md:text-right">
                    <a href="{{ route('pages.show', 'privacy') }}">Privacy Policy</a>
                </p>
            </div>

            <div class="text-2xs flex-1 text-balance">
                <p>
                    SCRABBLE® is a registered trademark of HASBRO, Inc., manufacturer of the SCRABBLE® Brand Crossword
                    Game.
                </p>
                <p>
                    The SCRABBLE® trademark is owned by J.W. Spear and Sons, PLC, a subsidiary of Mattel, Inc. outside
                    of the U.S. and Canada.
                </p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
