{{-- Light/Dark switch. Relies on the global `theme` Alpine store set in the layout. --}}
<button type="button"
    x-data
    @click="$store.theme.toggle()"
    class="inline-flex items-center gap-2 rounded-full border border-line-light bg-white p-1 dark:border-line-dark dark:bg-surface-dark-2"
    :aria-label="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'">
    <span class="grid h-6 w-6 place-items-center rounded-full transition"
          :class="!$store.theme.dark ? 'bg-primary-100 text-primary-600' : 'text-gray-400'">
        <x-ui.icon name="sun" class="h-3.5 w-3.5" />
    </span>
    <span class="grid h-6 w-6 place-items-center rounded-full transition"
          :class="$store.theme.dark ? 'bg-primary-500/20 text-primary-300' : 'text-gray-400'">
        <x-ui.icon name="moon" class="h-3.5 w-3.5" />
    </span>
</button>
