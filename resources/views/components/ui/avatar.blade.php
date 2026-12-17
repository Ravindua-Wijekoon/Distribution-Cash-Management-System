@props(['name' => '?', 'size' => 'md'])

@php
    $sizes = ['sm' => 'h-8 w-8 text-xs', 'md' => 'h-9 w-9 text-sm', 'lg' => 'h-11 w-11 text-base'];
    $initials = collect(explode(' ', trim($name)))
        ->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->join('');
@endphp

<span {{ $attributes->merge(['class' => ($sizes[$size] ?? $sizes['md']).' grid place-items-center rounded-full bg-gradient-to-br from-primary-400 to-primary-600 font-semibold text-white']) }}>
    {{ $initials ?: '?' }}
</span>
