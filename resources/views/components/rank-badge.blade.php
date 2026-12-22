@props(['rank'])

@if ($rank)
    <span
        class="ml-1 inline-flex size-4 items-center justify-center rounded-full text-[10px] font-bold text-white {{ [1 => 'bg-yellow-500', 2 => 'bg-gray-400', 3 => 'bg-amber-700', 4 => 'bg-sky-600', 5 => 'bg-sky-600'][$rank] }}"
        title="Ranked {{ $rank }}"
    >{{ $rank }}</span>
@endif
