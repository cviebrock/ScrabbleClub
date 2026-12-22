@props(['type', 'options', 'height' => '300px'])

{{-- Initialised by resources/js/charts/index.js: `type` names a chart module, `options` is its data. --}}
<div {{ $attributes->except('style')->class('w-full') }}
     data-chart="{{ $type }}"
     data-options='@json($options)'
     style="{{ trim(($attributes->get('style') ?? '').' height: '.$height.';') }}"
     role="img"
     aria-label="{{ $attributes->get('aria-label', 'Chart') }}"></div>
