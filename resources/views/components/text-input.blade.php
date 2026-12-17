@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-line-light bg-white text-sm text-gray-800 placeholder-gray-400 shadow-sm transition focus:border-primary-400 focus:ring-primary-400 dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100 dark:placeholder-gray-500']) }}>
