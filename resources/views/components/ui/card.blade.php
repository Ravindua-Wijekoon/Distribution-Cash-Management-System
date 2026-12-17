@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark']) }}>
    @if ($title || isset($actions))
        <div class="flex items-start justify-between gap-3 border-b border-line-light px-5 py-4 dark:border-line-dark">
            <div>
                @if ($title)<h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>@endif
                @if ($subtitle)<p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions){{ $actions }}@endisset
        </div>
        <div class="{{ $padding }}">{{ $slot }}</div>
    @else
        <div class="{{ $padding }}">{{ $slot }}</div>
    @endif
</div>
