@props([
    'label' => '',
    'value' => '',
    'emoji' => null,
    'caption' => null,
    'trend' => null,       // e.g. "25%"
    'trendDir' => 'up',    // up | down
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark']) }}>
    <div class="flex items-center gap-2 text-sm font-medium text-gray-500 dark:text-gray-400">
        @if ($emoji)<span class="text-base">{{ $emoji }}</span>@endif
        <span>{{ $label }}</span>
    </div>

    <div class="mt-2 flex items-end justify-between gap-2">
        <div>
            <div class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $value }}</div>
            @if ($caption)<div class="mt-1 text-xs text-gray-400">{{ $caption }}</div>@endif
        </div>

        @if ($trend !== null)
            <span @class([
                'inline-flex items-center gap-0.5 rounded-lg px-1.5 py-0.5 text-xs font-semibold',
                'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400' => $trendDir === 'up',
                'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400' => $trendDir !== 'up',
            ])>
                @if ($trendDir === 'up')
                    <svg viewBox="0 0 24 24" class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M9 7h8v8"/></svg>
                @else
                    <svg viewBox="0 0 24 24" class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7l10 10M17 9v8H9"/></svg>
                @endif
                {{ $trend }}
            </span>
        @endif
    </div>
</div>
