@props(['valid'])

<span class="mr-0.5 font-black opacity-25" title="{{ $valid ? 'Valid' : 'Phoney' }}">{{ $valid ? '✓' : '✗' }}</span>
