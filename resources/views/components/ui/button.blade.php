@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-surface-dark disabled:opacity-50 disabled:pointer-events-none';

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-5 py-3 text-sm',
    ];

    $variants = [
        'primary'   => 'bg-primary-600 text-white shadow-sm hover:bg-primary-700',
        'secondary' => 'border border-line-light bg-white text-gray-700 hover:bg-gray-50 dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-200 dark:hover:bg-white/5',
        'danger'    => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
        'ghost'     => 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5',
        'soft'      => 'bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/15 dark:text-primary-300 dark:hover:bg-primary-500/25',
    ];

    $classes = implode(' ', [$base, $sizes[$size] ?? $sizes['md'], $variants[$variant] ?? $variants['primary']]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
