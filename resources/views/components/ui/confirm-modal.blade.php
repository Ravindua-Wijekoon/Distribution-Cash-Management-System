@props([
    'show' => false,
    'title' => 'Delete record',
    'message' => 'This record will be removed (soft delete) and hidden from lists. It can be restored from the database if needed.',
    'onConfirm' => 'deleteConfirmed',
    'onCancel' => 'cancelDelete',
    'confirmLabel' => 'Delete',
    'confirmIcon' => 'trash',
    'confirmVariant' => 'danger',
    'iconTone' => 'red',
])

@php
    $tones = [
        'red' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
    ];
@endphp

@if ($show)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-data
         x-on:keydown.escape.window="$wire.{{ $onCancel }}()"
         role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" wire:click="{{ $onCancel }}"></div>

        {{-- Panel --}}
        <div class="relative w-full max-w-md animate-fade-in rounded-2xl border border-line-light bg-surface-light p-6 shadow-card-hover dark:border-line-dark dark:bg-surface-dark">
            <div class="flex gap-4">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full {{ $tones[$iconTone] ?? $tones['red'] }}">
                    <x-ui.icon name="warning" class="h-5 w-5" />
                </span>
                <div class="pt-0.5">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $message }}</p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="secondary" wire:click="{{ $onCancel }}">Cancel</x-ui.button>
                <x-ui.button :variant="$confirmVariant" wire:click="{{ $onConfirm }}" wire:loading.attr="disabled">
                    <x-ui.icon :name="$confirmIcon" class="h-4 w-4" /> {{ $confirmLabel }}
                </x-ui.button>
            </div>
        </div>
    </div>
@endif
