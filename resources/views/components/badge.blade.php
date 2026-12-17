@props(['color' => 'gray'])

{{-- Back-compat alias → unified theme component. --}}
<x-ui.badge :color="$color" {{ $attributes }}>{{ $slot }}</x-ui.badge>
