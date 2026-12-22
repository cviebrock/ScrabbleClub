@props(['up', 'down', 'first' => false, 'last' => false])

<div class="inline-flex gap-1">
    @foreach (['up' => [$up, $first, '↑'], 'down' => [$down, $last, '↓']] as $direction => [$url, $disabled, $arrow])
        <form method="POST" action="{{ $url }}">
            @csrf
            @method('PATCH')
            <button
                type="submit"
                @disabled($disabled)
                aria-label="Move {{ $direction }}"
                class="w-7 cursor-pointer rounded border border-gray-300 py-0.5 text-gray-700 hover:bg-gray-100 disabled:cursor-default disabled:opacity-30 disabled:hover:bg-transparent"
            >
                {{ $arrow }}
            </button>
        </form>
    @endforeach
</div>
