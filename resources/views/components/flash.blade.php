@php
    $styles = [
        'success' => 'border-green-300 bg-green-50 text-green-900',
        'error'   => 'border-red-300 bg-red-50 text-red-900',
        'warning' => 'border-yellow-300 bg-yellow-50 text-yellow-900',
        'info'    => 'border-sky-300 bg-sky-50 text-sky-900',
    ];
@endphp

@foreach ($styles as $type => $classes)
    @if (session()->has($type))
        <div
            role="{{ $type === 'error' ? 'alert' : 'status' }}"
            class="mb-6 rounded border px-4 py-3 text-sm {{ $classes }}"
        >
            {{ session($type) }}
        </div>
    @endif
@endforeach
