@props([
    'show' => false,
    'model' => null,      // Livewire property to set false on close (e.g. "showForm")
    'onClose' => null,    // OR a Livewire method to call on close (e.g. "closeLine")
    'maxWidth' => 'lg',
])

@php
    $widths = [
        'sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg',
        'xl' => 'max-w-xl', '2xl' => 'max-w-2xl', '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl', '5xl' => 'max-w-5xl',
    ][$maxWidth] ?? 'max-w-lg';

    $clickClose = $onClose ? $onClose : ($model ? "\$set('{$model}', false)" : null);
    $escClose = $onClose ? "\$wire.{$onClose}()" : ($model ? "\$wire.set('{$model}', false)" : null);
@endphp

@if ($show)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-hidden p-4 sm:p-6"
         x-data
         @if ($escClose) x-on:keydown.escape.window="{{ $escClose }}" @endif
         role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"
             @if ($clickClose) wire:click="{{ $clickClose }}" @endif></div>

        {{-- Dialog: fixed max-height; its OWN content scrolls when it overflows --}}
        <div class="scroll-slim relative max-h-[calc(100vh-3rem)] w-full overflow-y-auto {{ $widths }} animate-fade-in rounded-2xl border border-line-light bg-surface-light shadow-card-hover dark:border-line-dark dark:bg-surface-dark">
            {{ $slot }}
        </div>
    </div>
@endif
