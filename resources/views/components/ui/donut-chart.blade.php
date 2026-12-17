@props(['slices' => [], 'total' => null])

@php
    // Circumference of r=15.9155 is ~100, so each slice's percentage of the
    // total maps directly to a stroke-dasharray length out of 100.
    $sum = collect($slices)->sum('value');
    $denom = max(0.01, $total ?? $sum);
    $offset = 25; // start at 12 o'clock instead of the default 3 o'clock
@endphp

<div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center sm:justify-center">
    <div class="relative h-64 w-64 flex-shrink-0">
        <svg viewBox="0 0 42 42" class="h-full w-full -rotate-0">
            <circle cx="21" cy="21" r="15.9155" fill="transparent" stroke-width="4"
                    class="stroke-gray-100 dark:stroke-white/10" />
            @foreach ($slices as $label => $s)
                @php
                    $pct = round($s['value'] / $denom * 100, 3);
                    $dash = $pct.' '.max(0, 100 - $pct);
                @endphp
                @if ($pct > 0)
                    <circle cx="21" cy="21" r="15.9155" fill="transparent" stroke-width="4"
                            stroke-dasharray="{{ $dash }}" stroke-dashoffset="{{ $offset }}"
                            class="{{ $s['stroke'] }}"><title>{{ $label }}: {{ $pct }}%</title></circle>
                @endif
                @php $offset -= $pct; @endphp
            @endforeach
        </svg>
        @if ($sum <= 0)
            <div class="absolute inset-0 flex items-center justify-center text-xs text-gray-400">No data</div>
        @endif
    </div>
    <ul class="w-full max-w-[220px] space-y-2 text-xs">
        @forelse ($slices as $label => $s)
            <li class="flex items-center justify-between gap-2">
                <span class="flex min-w-0 items-center gap-2 text-gray-600 dark:text-gray-300">
                    <span class="inline-block h-3 w-3 flex-shrink-0 rounded-full {{ $s['dot'] }}"></span>
                    <span class="truncate">{{ $label }}</span>
                </span>
                <span class="flex-shrink-0 whitespace-nowrap font-medium tabular-nums text-gray-900 dark:text-white">{{ round($s['value'] / $denom * 100, 1) }}%</span>
            </li>
        @empty
            <li class="text-gray-400">No data.</li>
        @endforelse
    </ul>
</div>
