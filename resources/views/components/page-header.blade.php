@props(['title'])

@if (isset($actions) || isset($subtitle))
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            @isset($subtitle)
                <p class="text-sm text-gray-500 uppercase">{{ $subtitle }}</p>
            @endisset
        </div>
        @isset($actions)
            <div class="flex items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
@else
    <h1 class="mb-6 text-3xl font-bold">{{ $title }}</h1>
@endif
