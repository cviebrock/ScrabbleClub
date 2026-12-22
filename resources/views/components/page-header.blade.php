@props(['title'])

<div class="mb-6 flex items-center justify-between gap-4">
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    @isset($actions)
        <div class="flex items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
