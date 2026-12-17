@props(['color' => 'gray'])

@php
    $map = [
        'gray'   => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
        'primary'=> 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300',
        'green'  => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
        'red'    => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400',
        'yellow' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
        'orange' => 'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400',
        'blue'   => 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
    ];
    $classes = $map[$color] ?? $map['gray'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium $classes"]) }}>
    {{ $slot }}
</span>
