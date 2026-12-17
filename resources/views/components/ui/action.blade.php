@props([
    'variant' => 'default',
    'href' => null,
])

@php
    $map = [
        'default' => 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10',
        'primary' => 'text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-500/15',
        'danger'  => 'text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/15',
        'success' => 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/15',
        'info'    => 'text-sky-600 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-sky-500/15',
        'warning' => 'text-orange-600 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-orange-500/15',
    ];
    $classes = 'inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 '.($map[$variant] ?? $map['default']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
