<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-xl border border-line-light bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:opacity-50 dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-200 dark:hover:bg-white/5 dark:focus-visible:ring-offset-surface-dark']) }}>
    {{ $slot }}
</button>
