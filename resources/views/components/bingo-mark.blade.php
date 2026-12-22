@props(['valid'])

<span class="mr-1/2 font-black text-sky-200" title="{{ $valid ? 'Valid' : 'Phoney' }}">{{ $valid ? '✓' : '✗' }}</span>
