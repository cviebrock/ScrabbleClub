@props(['valid'])

<span class="mr-1 text-gray-400" title="{{ $valid ? 'Valid' : 'Phoney' }}">{{ $valid ? '✓' : '✗' }}</span>
