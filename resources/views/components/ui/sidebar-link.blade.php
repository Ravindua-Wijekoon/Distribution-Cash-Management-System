@props([
    'href' => '#',
    'icon' => 'dashboard',
    'active' => false,
    'badge' => null,
])

<a href="{{ $href }}" wire:navigate
   @class([
       'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
       'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-sm' => $active,
       'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5' => ! $active,
   ])>
    <x-ui.icon :name="$icon" class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-200' }}" />
    <span class="flex-1">{{ $slot }}</span>
    @if ($badge)
        <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">{{ $badge }}</span>
    @endif
</a>
